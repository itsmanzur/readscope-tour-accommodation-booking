<?php

declare(strict_types=1);

namespace Readscope\Templates\Designs;

use Readscope\Templates\Blocks;
use Readscope\Templates\Context;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * For agencies with tours of several days in several places.
 *
 * @package Readscope\Templates\Designs
 */
final class TourOperator extends Design
{
    public function slug(): string
    {
        return 'operator';
    }

    public function name(): string
    {
        return __('Tour operator', 'the-readscope-tour-and-accommodation-booking');
    }

    public function description(): string
    {
        return __('For agencies with tours in several places. A large photo with the search bar first, then destinations and tours.', 'the-readscope-tour-and-accommodation-booking');
    }

    public function sells(): string
    {
        return 'tours';
    }

    public function colors(): array
    {
        return ['#0369a1', '#075985', '#f97316'];
    }

    protected function photos(): array
    {
        return [
            'about'   => ['alps-1', __('Train below snowy cliffs', 'the-readscope-tour-and-accommodation-booking')],
            'contact' => ['sajek-1', __('Clouds in a green valley', 'the-readscope-tour-and-accommodation-booking')],
        ];
    }

    protected function home(Context $site): array
    {
        return [
            $this->section(
                'rs-tpl-hero',
                Blocks::group(
                    'rs-tpl-hero-stage',
                    Blocks::photo($site->photo('bali-1'), __('Green cliff above a turquoise sea', 'the-readscope-tour-and-accommodation-booking'), 'rs-tpl-hero-photo'),
                    Blocks::group(
                        'rs-tpl-hero-text',
                        Blocks::heading(1, __('Go further than the guidebook', 'the-readscope-tour-and-accommodation-booking')),
                        Blocks::text(__('Tours with local guides, a clear day plan and a price you know before you leave.', 'the-readscope-tour-and-accommodation-booking'), 'rs-tpl-lead')
                    )
                ),
                Blocks::plugin('search-bar')
            ),
            $this->section(
                'rs-tpl-places',
                $this->head(__('Where would you like to go?', 'the-readscope-tour-and-accommodation-booking'), '', [__('All destinations', 'the-readscope-tour-and-accommodation-booking') => $site->url('destinations')]),
                Blocks::plugin('destination-tiles', ['count' => 5])
            ),
            $this->section(
                'rs-tpl-cards',
                $this->head(__('Tours you can book now', 'the-readscope-tour-and-accommodation-booking'), __('Choose a date online and get your confirmation by email.', 'the-readscope-tour-and-accommodation-booking'), [__('All tours', 'the-readscope-tour-and-accommodation-booking') => $site->url('tours')]),
                Blocks::plugin('tour-grid', ['count' => 6, 'columns' => 3])
            ),
            $this->section(
                'rs-tpl-split',
                Blocks::photo($site->photo('alps-1'), __('Train below snowy cliffs', 'the-readscope-tour-and-accommodation-booking'), 'rs-tpl-photo'),
                Blocks::group(
                    'rs-tpl-split-text',
                    Blocks::heading(2, __('We plan it, you enjoy it', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::text(__('Transport, beds, tickets and guides are arranged before you leave. Every tour page tells you what is included, what is not and what each day brings.', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::buttons([__('How we work', 'the-readscope-tour-and-accommodation-booking') => $site->url('about')])
                )
            ),
            $this->section(
                'rs-tpl-steps',
                Blocks::heading(2, __('From idea to boarding in three steps', 'the-readscope-tour-and-accommodation-booking')),
                $this->points('rs-tpl-points rs-tpl-numbered', [
                    __('Choose a tour', 'the-readscope-tour-and-accommodation-booking')   => __('Compare the day plans, photos and prices.', 'the-readscope-tour-and-accommodation-booking'),
                    __('Pick your date', 'the-readscope-tour-and-accommodation-booking')  => __('The calendar shows how many places are left.', 'the-readscope-tour-and-accommodation-booking'),
                    __('Pack your bag', 'the-readscope-tour-and-accommodation-booking')   => __('Your voucher with all the details arrives by email.', 'the-readscope-tour-and-accommodation-booking')
                ])
            ),
            $this->invitation($site, __('Need a trip made for you?', 'the-readscope-tour-and-accommodation-booking'), __('Tell us who is coming, when and what you like. We will plan the rest.', 'the-readscope-tour-and-accommodation-booking')),
        ];
    }
}
