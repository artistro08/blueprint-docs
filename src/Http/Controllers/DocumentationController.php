<?php

namespace Artistro08\BlueprintDocs\Http\Controllers;

use Artistro08\BlueprintDocs\Support\PermissionMapper;
use Artistro08\BlueprintDocs\Support\TableOfContents;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Statamic\Http\Controllers\CP\CpController;

class DocumentationController extends CpController
{
    /**
     * Source types in display order, mapped to their section labels.
     *
     * @var array<string, string>
     */
    private const TYPE_LABELS = [
        'collection' => 'Collections',
        'taxonomy' => 'Taxonomies',
        'navigation' => 'Navigation',
        'asset_container' => 'Media',
        'form' => 'Forms',
        'global' => 'Global',
        'user' => 'User',
    ];

    /**
     * Control Panel icon for each source type's section.
     *
     * @var array<string, string>
     */
    private const TYPE_ICONS = [
        'collection' => 'collections',
        'taxonomy' => 'taxonomies',
        'navigation' => 'navigation',
        'asset_container' => 'assets',
        'form' => 'forms',
        'global' => 'earth',
        'user' => 'users',
    ];

    public function index(): Response
    {
        $user = User::current();

        $byType = Entry::query()->where('collection', 'documentation')->get()
            ->filter(fn ($entry): bool => self::canSee($user, $entry))
            ->groupBy(fn ($entry) => (string) $entry->get('source_type'));

        $groups = collect(self::TYPE_LABELS)
            ->map(fn ($label, $type) => [
                'type' => $type,
                'label' => $label,
                'icon' => self::TYPE_ICONS[$type] ?? 'entry',
                'sources' => self::sourcesFor($byType[$type] ?? collect()),
            ])
            ->filter(fn ($group) => count($group['sources']) > 0)
            ->values()
            ->all();

        return Inertia::render('blueprint-docs/Index', ['groups' => $groups]);
    }

    /**
     * Group a single type's doc entries by their source, splitting a source
     * with more than one blueprint into a nested section.
     *
     * @param  Collection  $entries
     * @return array<int, array{handle: string, title: string, multiple: bool, entries: array<int, array{id: string, title: string, show_url: string}>}>
     */
    private static function sourcesFor($entries): array
    {
        return $entries
            ->groupBy(fn ($entry) => (string) $entry->get('source_handle'))
            ->map(function ($sourceEntries) {
                $sourceTitle = self::splitTitle((string) $sourceEntries->first()->get('title'))[0];

                return [
                    'handle' => (string) $sourceEntries->first()->get('source_handle'),
                    'title' => $sourceTitle,
                    'multiple' => $sourceEntries->count() > 1,
                    'entries' => $sourceEntries->map(fn ($entry) => [
                        'id' => $entry->id(),
                        'title' => self::splitTitle((string) $entry->get('title'))[1],
                        'show_url' => cp_route('blueprint-docs.show', $entry->id()),
                    ])->sortBy('title')->values()->all(),
                ];
            })
            ->sortBy('title')
            ->values()
            ->all();
    }

    /**
     * Split a "Source — Blueprint" doc title into [sourceTitle, blueprintTitle].
     * Falls back to the whole string for both when there is no separator.
     *
     * @return array{0: string, 1: string}
     */
    private static function splitTitle(string $title): array
    {
        $parts = array_pad(explode(' — ', $title, 2), 2, '');

        return [$parts[0], $parts[1] !== '' ? $parts[1] : $parts[0]];
    }

    public function show(string $id): Response
    {
        $entry = Entry::find($id);

        abort_if(! $entry || $entry->collection()->handle() !== 'documentation', 404);
        abort_unless(self::canSee(User::current(), $entry), 403);

        $document = TableOfContents::generate((string) $entry->augmentedValue('body'));

        return Inertia::render('blueprint-docs/Show', [
            'title' => $entry->get('title'),
            'html' => $document['html'],
            'toc' => $document['items'],
            'editUrl' => User::current()?->isSuper() ? $entry->editUrl() : null,
            'indexUrl' => cp_route('blueprint-docs.index'),
        ]);
    }

    public static function canSee(?UserContract $user, EntryContract $entry): bool
    {
        if ($user && $user->isSuper()) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        try {
            $permission = PermissionMapper::for((string) $entry->get('source_type'), (string) $entry->get('source_handle'));
        } catch (InvalidArgumentException) {
            return false;
        }

        return $user->hasPermission($permission);
    }
}
