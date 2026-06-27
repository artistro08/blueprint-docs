<?php

namespace Artistro08\BlueprintDocs\Tests\Feature;

use Artistro08\BlueprintDocs\Tests\TestCase;
use Inertia\Testing\AssertableInertia as Assert;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Role;
use Statamic\Facades\User;

class DocumentationScreenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $docsEntriesDir = __DIR__.'/../__fixtures__/content/collections/documentation/';
        if (is_dir($docsEntriesDir)) {
            foreach (glob($docsEntriesDir.'*.md') ?: [] as $file) {
                unlink($file);
            }
        }
    }

    private function makeDoc(string $slug, string $handle): void
    {
        Collection::make('documentation')->title('Documentation')->save();
        Entry::make()->collection('documentation')->slug($slug)->data([
            'title' => 'Pages — Page',
            'source_type' => 'collection',
            'source_handle' => $handle,
            'blueprint_handle' => 'page',
            'body' => "# Pages\n\nHello docs.",
        ])->save();
    }

    public function test_super_user_sees_entry(): void
    {
        $this->makeDoc('collection-pages-page', 'pages');
        $user = User::make()->makeSuper()->save();

        $this->actingAs($user)
            ->get(cp_route('blueprint-docs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('blueprint-docs/Index')
                ->has('groups')
                ->where('groups', fn ($groups) => collect($groups)
                    ->flatMap(fn ($g) => collect($g['sources'])->pluck('title'))
                    ->contains('Pages'))
            );
    }

    public function test_user_without_permission_does_not_see_entry(): void
    {
        $this->makeDoc('collection-pages-page', 'pages');
        Role::make('editor')->addPermission('access cp')->save();
        $user = User::make()->assignRole('editor')->save();

        $this->actingAs($user)
            ->get(cp_route('blueprint-docs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('blueprint-docs/Index')
                ->has('groups')
                ->where('groups', fn ($groups) => ! collect($groups)
                    ->flatMap(fn ($g) => collect($g['sources'])->pluck('title'))
                    ->contains('Pages'))
            );
    }

    public function test_show_403s_without_permission(): void
    {
        $this->makeDoc('collection-pages-page', 'pages');
        Role::make('editor')->addPermission('access cp')->save();
        $user = User::make()->assignRole('editor')->save();

        $entry = Entry::query()->where('collection', 'documentation')->first();

        $this->actingAs($user)
            ->get(cp_route('blueprint-docs.show', $entry->id()))
            ->assertForbidden();
    }

    public function test_malformed_source_type_does_not_500_for_non_super_user(): void
    {
        Collection::make('documentation')->title('Documentation')->save();
        Entry::make()->collection('documentation')->slug('bogus-entry')->data([
            'title' => 'Bogus Entry — Malformed',
            'source_type' => 'bogus',
            'source_handle' => 'whatever',
            'blueprint_handle' => 'page',
            'body' => '# Bogus',
        ])->save();

        Role::make('editor')->addPermission('access cp')->save();
        $user = User::make()->assignRole('editor')->save();

        $this->actingAs($user)
            ->get(cp_route('blueprint-docs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('blueprint-docs/Index')
                ->where('groups', fn ($groups) => ! collect($groups)
                    ->flatMap(fn ($g) => collect($g['sources'])->pluck('title'))
                    ->contains('Bogus Entry'))
            );
    }

    public function test_documentation_collection_listing_redirects_to_custom_screen(): void
    {
        $user = User::make()->makeSuper()->save();

        $this->actingAs($user)
            ->get(cp_route('collections.show', 'documentation'))
            ->assertRedirect(cp_route('blueprint-docs.index'));
    }

    public function test_groups_are_ordered_by_type(): void
    {
        Collection::make('documentation')->title('Documentation')->save();

        $make = function (string $slug, string $type): void {
            Entry::make()->collection('documentation')->slug($slug)->data([
                'title' => $slug,
                'source_type' => $type,
                'source_handle' => 'h',
                'blueprint_handle' => 'b',
                'body' => '# x',
            ])->save();
        };

        // Created deliberately out of the canonical order.
        $make('u', 'user');
        $make('g', 'global');
        $make('c', 'collection');
        $make('n', 'navigation');

        $user = User::make()->makeSuper()->save();

        $this->actingAs($user)
            ->get(cp_route('blueprint-docs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('blueprint-docs/Index')
                ->where('groups', fn ($groups) => collect($groups)->pluck('label')->all()
                    === ['Collections', 'Navigation', 'Global', 'User'])
            );
    }

    public function test_source_with_multiple_blueprints_is_nested(): void
    {
        Collection::make('documentation')->title('Documentation')->save();

        $make = function (string $slug, string $blueprintTitle): void {
            Entry::make()->collection('documentation')->slug($slug)->data([
                'title' => 'Posts — '.$blueprintTitle,
                'source_type' => 'collection',
                'source_handle' => 'posts',
                'blueprint_handle' => $slug,
                'body' => '# x',
            ])->save();
        };

        $make('blog_post', 'Blog Post');
        $make('event', 'Event');

        $user = User::make()->makeSuper()->save();

        $this->actingAs($user)
            ->get(cp_route('blueprint-docs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('blueprint-docs/Index')
                ->where('groups', function ($groups) {
                    $posts = collect($groups)
                        ->firstWhere('type', 'collection')['sources'][0] ?? null;

                    return $posts !== null
                        && $posts['title'] === 'Posts'
                        && $posts['multiple'] === true
                        && collect($posts['entries'])->pluck('title')->all() === ['Blog Post', 'Event'];
                })
            );
    }
}
