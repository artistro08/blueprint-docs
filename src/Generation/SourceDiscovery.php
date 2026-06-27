<?php

namespace Artistro08\BlueprintDocs\Generation;

use Statamic\Facades\AssetContainer;
use Statamic\Facades\Collection;
use Statamic\Facades\Form;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Nav;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\User;

class SourceDiscovery
{
    /**
     * @return array<int, SourceBlueprint>
     */
    public static function all(): array
    {
        $sources = [];

        foreach (Collection::all() as $collection) {
            if ($collection->handle() === 'documentation') {
                continue;
            }
            foreach ($collection->entryBlueprints() as $blueprint) {
                $sources[] = new SourceBlueprint('collection', $collection->handle(), $collection->title(), $blueprint->handle(), $blueprint);
            }
        }

        foreach (Taxonomy::all() as $taxonomy) {
            foreach ($taxonomy->termBlueprints() as $blueprint) {
                $sources[] = new SourceBlueprint('taxonomy', $taxonomy->handle(), $taxonomy->title(), $blueprint->handle(), $blueprint);
            }
        }

        foreach (GlobalSet::all() as $set) {
            if ($blueprint = $set->blueprint()) {
                $sources[] = new SourceBlueprint('global', $set->handle(), $set->title(), $blueprint->handle(), $blueprint);
            }
        }

        foreach (Nav::all() as $nav) {
            if ($blueprint = $nav->blueprint()) {
                $sources[] = new SourceBlueprint('navigation', $nav->handle(), $nav->title(), $blueprint->handle(), $blueprint);
            }
        }

        foreach (Form::all() as $form) {
            if ($blueprint = $form->blueprint()) {
                $sources[] = new SourceBlueprint('form', $form->handle(), $form->title(), $blueprint->handle(), $blueprint);
            }
        }

        foreach (AssetContainer::all() as $container) {
            if ($blueprint = $container->blueprint()) {
                $sources[] = new SourceBlueprint('asset_container', $container->handle(), $container->title(), $blueprint->handle(), $blueprint);
            }
        }

        if ($blueprint = User::blueprint()) {
            $sources[] = new SourceBlueprint('user', 'user', 'Users', $blueprint->handle(), $blueprint);
        }

        return $sources;
    }
}
