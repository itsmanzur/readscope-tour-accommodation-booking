<?php

declare(strict_types=1);

namespace Readscope\Templates\Designs;

use Readscope\Templates\Blocks;
use Readscope\Templates\Context;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * For day trips, boat trips and activities.
 *
 * @package Readscope\Templates\Designs
 */
final class DayTours extends Design
{
    public function slug(): string
    {
        return 'daytours';
    }

    public function name(): string
    {
        return __('Day tours', 'the-readscope-tour-and-accommodation-booking');
    }

    public function description(): string
    {
        return __('For day trips, boat trips and activities. Bright and playful, with your trips right at the top.', 'the-readscope-tour-and-accommodation-booking');
    }

    public function sells(): string
    {
        return 'tours';
    }

    public function colors(): array
    {
        return ['#c2410c', '#9a3412', '#f59e0b'];
    }

    protected function photos(): array
    {
        return [
            'about'   => ['coxsbazar-2', __('Wooden boats on a river bank', 'the-readscope-tour-and-accommodation-booking')],
            'contact' => ['alps-3', __('Green lake between mountains', 'the-readscope-tour-and-accommodation-booking')],
        ];
    }

    protected function home(Context $site): array
    {
        return [
            $this->section(
                'rs-tpl-hero',
                Blocks::group(
                    'rs-tpl-hero-text',
                    Blocks::heading(1, __('Back by dinner, with a story to tell', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::text(__('Short trips for people with one free day. Choose a date, meet your guide and go.', 'the-readscope-tour-and-accommodation-booking'), 'rs-tpl-lead'),
                    Blocks::buttons([__('See the trips', 'the-readscope-tour-and-accommodation-booking') => $site->url('tours')])
                ),
                Blocks::group(
                    'rs-tpl-collage',
                    Blocks::photo($site->photo('dubai-2'), __('Camel in front of the setting sun', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::photo($site->photo('bali-3'), __('Waves below a rocky coast', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::photo($site->photo('sajek-1'), __('Clouds in a green valley', 'the-readscope-tour-and-accommodation-booking'))
                )
            ),
            $this->section(
                'rs-tpl-cards',
                $this->head(__('What will you do tomorrow?', 'the-readscope-tour-and-accommodation-booking'), '', [__('All trips', 'the-readscope-tour-and-accommodation-booking') => $site->url('tours')]),
                Blocks::plugin('tour-grid', ['count' => 6, 'columns' => 3])
            ),
            $this->section(
                'rs-tpl-steps',
                Blocks::heading(2, __('How your day goes', 'the-readscope-tour-and-accommodation-booking')),
                $this->points('rs-tpl-points', [
                    __('We meet', 'the-readscope-tour-and-accommodation-booking')      => __('The meeting point and time are on your voucher.', 'the-readscope-tour-and-accommodation-booking'),
                    __('We explore', 'the-readscope-tour-and-accommodation-booking')   => __('Your guide knows the way, the stories and the best place for photos.', 'the-readscope-tour-and-accommodation-booking'),
                    __('We bring you back', 'the-readscope-tour-and-accommodation-booking') => __('In time for dinner, tired and happy.', 'the-readscope-tour-and-accommodation-booking')
                ])
            ),
            $this->section(
                'rs-tpl-places',
                $this->head(__('Pick a place', 'the-readscope-tour-and-accommodation-booking'), '', [__('All destinations', 'the-readscope-tour-and-accommodation-booking') => $site->url('destinations')]),
                Blocks::plugin('destination-tiles', ['count' => 5])
            ),
            $this->section(
                'rs-tpl-split',
                Blocks::group(
                    'rs-tpl-split-text',
                    Blocks::heading(2, __('What to bring', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::text(__('Good shoes, water, sun cream and your voucher on your phone. If a trip needs anything else, its page tells you.', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::buttons([__('More questions', 'the-readscope-tour-and-accommodation-booking') => $site->url('faq')])
                ),
                Blocks::photo($site->photo('coxsbazar-2'), __('Wooden boats on a river bank', 'the-readscope-tour-and-accommodation-booking'), 'rs-tpl-photo')
            ),
            $this->invitation($site, __('Coming with a group?', 'the-readscope-tour-and-accommodation-booking'), __('Schools, teams and families: tell us how many you are, and we will plan your day.', 'the-readscope-tour-and-accommodation-booking')),
        ];
    }
}
