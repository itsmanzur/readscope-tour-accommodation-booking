<?php

declare(strict_types=1);

namespace Readscope\Templates\Designs;

use Readscope\Templates\Blocks;
use Readscope\Templates\Context;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * For one hotel, resort or guest house.
 *
 * @package Readscope\Templates\Designs
 */
final class BoutiqueHotel extends Design
{
    public function slug(): string
    {
        return 'hotel';
    }

    public function name(): string
    {
        return __('Boutique hotel', 'the-readscope-tour-and-accommodation-booking');
    }

    public function description(): string
    {
        return __('For one hotel, resort or guest house. Calm colours, large photos and your rooms with prices.', 'the-readscope-tour-and-accommodation-booking');
    }

    public function sells(): string
    {
        return 'hotels';
    }

    public function colors(): array
    {
        return ['#7c5a2e', '#5f4421', '#b08d57'];
    }

    public function pages(): array
    {
        $pages = parent::pages();
        unset($pages['tours']);

        return [
            'home'         => $pages['home'],
            'rooms'        => ['title' => __('Rooms', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'rooms'],
            'destinations' => ['title' => __('Around the hotel', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'around-the-hotel'],
        ] + $pages;
    }

    protected function photos(): array
    {
        return [
            'about'   => ['resort-1', __('Hotel pool in a garden', 'the-readscope-tour-and-accommodation-booking')],
            'contact' => ['room-1', __('Bright room with a large bed', 'the-readscope-tour-and-accommodation-booking')],
        ];
    }

    protected function home(Context $site): array
    {
        return [
            $this->section(
                'rs-tpl-hero',
                Blocks::group(
                    'rs-tpl-hero-text',
                    Blocks::text($site->name, 'rs-tpl-name'),
                    Blocks::heading(1, __('Stay a little longer', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::text(__('Quiet rooms, a pool under the palms and time that belongs to you.', 'the-readscope-tour-and-accommodation-booking'), 'rs-tpl-lead'),
                    Blocks::buttons([__('See the rooms', 'the-readscope-tour-and-accommodation-booking') => $site->url('rooms'), __('Ask us', 'the-readscope-tour-and-accommodation-booking') => $site->url('contact')])
                ),
                Blocks::photo($site->photo('resort-2'), __('Hotel pool under palm trees in the evening', 'the-readscope-tour-and-accommodation-booking'), 'rs-tpl-hero-photo')
            ),
            $this->section(
                'rs-tpl-cards',
                $this->head(__('Rooms', 'the-readscope-tour-and-accommodation-booking'), __('Book directly with us. You see the price for your nights before you send anything.', 'the-readscope-tour-and-accommodation-booking'), [__('All rooms', 'the-readscope-tour-and-accommodation-booking') => $site->url('rooms')]),
                Blocks::plugin('room-grid', ['count' => 3, 'columns' => 3])
            ),
            $this->section(
                'rs-tpl-day',
                Blocks::heading(2, __('A day with us', 'the-readscope-tour-and-accommodation-booking')),
                Blocks::group(
                    'rs-tpl-moments',
                    $this->moment($site, 'room-1', __('Bright room with a large bed', 'the-readscope-tour-and-accommodation-booking'), __('Morning', 'the-readscope-tour-and-accommodation-booking'), __('Sleep in. The curtains are thick and nobody knocks.', 'the-readscope-tour-and-accommodation-booking')),
                    $this->moment($site, 'resort-1', __('Hotel pool in a garden', 'the-readscope-tour-and-accommodation-booking'), __('Afternoon', 'the-readscope-tour-and-accommodation-booking'), __('A swim, a book and the shade of the garden.', 'the-readscope-tour-and-accommodation-booking')),
                    $this->moment($site, 'coxsbazar-1', __('Sunset on a wide beach', 'the-readscope-tour-and-accommodation-booking'), __('Evening', 'the-readscope-tour-and-accommodation-booking'), __('Walk down to the water and watch the sky change.', 'the-readscope-tour-and-accommodation-booking'))
                )
            ),
            $this->section(
                'rs-tpl-facts',
                Blocks::heading(2, __('Good to know', 'the-readscope-tour-and-accommodation-booking')),
                $this->points('rs-tpl-points', [
                    __('Arrival', 'the-readscope-tour-and-accommodation-booking')   => __('Check-in from 2 pm. Tell us if you come late, and we will wait for you.', 'the-readscope-tour-and-accommodation-booking'),
                    __('Departure', 'the-readscope-tour-and-accommodation-booking') => __('Check-out until 11 am. You can leave your bags with us.', 'the-readscope-tour-and-accommodation-booking'),
                    __('Families', 'the-readscope-tour-and-accommodation-booking')  => __('Ask us for an extra bed or a cot when you book.', 'the-readscope-tour-and-accommodation-booking')
                ])
            ),
            $this->invitation($site, __('When may we expect you?', 'the-readscope-tour-and-accommodation-booking'), __('Send us your dates or a question. We answer by email.', 'the-readscope-tour-and-accommodation-booking')),
        ];
    }

    private function moment(Context $site, string $photo, string $alt, string $title, string $text): string
    {
        return Blocks::group(
            'rs-tpl-moment',
            Blocks::photo($site->photo($photo), $alt, 'rs-tpl-photo'),
            Blocks::heading(3, $title),
            Blocks::text($text)
        );
    }

    protected function destinations(Context $site): array
    {
        return [
            $this->intro(__('Around the hotel', 'the-readscope-tour-and-accommodation-booking'), __('Write here what guests can reach on foot, and what is worth a longer trip.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section(
                'rs-tpl-day',
                Blocks::group(
                    'rs-tpl-moments',
                    $this->moment($site, 'coxsbazar-1', __('Sunset on a wide beach', 'the-readscope-tour-and-accommodation-booking'), __('On foot', 'the-readscope-tour-and-accommodation-booking'), __('Name the beach, the market or the view that is close by.', 'the-readscope-tour-and-accommodation-booking')),
                    $this->moment($site, 'hill-resort-1', __('Path between thatched cottages', 'the-readscope-tour-and-accommodation-booking'), __('Half a day', 'the-readscope-tour-and-accommodation-booking'), __('A village, a garden or a temple with a car or a bicycle.', 'the-readscope-tour-and-accommodation-booking')),
                    $this->moment($site, 'bali-3', __('Waves below a rocky coast', 'the-readscope-tour-and-accommodation-booking'), __('A full day', 'the-readscope-tour-and-accommodation-booking'), __('Your favourite trip, and when to leave to miss the crowds.', 'the-readscope-tour-and-accommodation-booking'))
                )
            ),
            $this->invitation($site, __('Shall we arrange a trip?', 'the-readscope-tour-and-accommodation-booking'), __('Tell us what you like. We know the drivers and the guides.', 'the-readscope-tour-and-accommodation-booking')),
        ];
    }

    protected function about(Context $site): array
    {
        [$photo, $alt] = $this->photos()['about'];

        return [
            /* translators: %s: name of the business */
            $this->intro(sprintf(__('About %s', 'the-readscope-tour-and-accommodation-booking'), $site->name), __('Write here how the house began and who runs it today. Two or three sentences are enough.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section(
                'rs-tpl-split',
                Blocks::photo($site->photo($photo), $alt, 'rs-tpl-photo'),
                Blocks::group(
                    'rs-tpl-split-text',
                    Blocks::heading(2, __('Small enough to know your name', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::text(__('We look after the house ourselves. If you need something, you talk to the people who can change it.', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::buttons([__('See the rooms', 'the-readscope-tour-and-accommodation-booking') => $site->url('rooms')])
                )
            ),
            $this->invitation($site, __('Questions before you book?', 'the-readscope-tour-and-accommodation-booking'), __('Write to us or call. We are happy to help.', 'the-readscope-tour-and-accommodation-booking')),
        ];
    }

    protected function questions(): array
    {
        return [
            __('How do I book a room?', 'the-readscope-tour-and-accommodation-booking') => __('Open a room, choose your nights and send the form. You get an email with your booking code.', 'the-readscope-tour-and-accommodation-booking'),
            __('How do I pay?', 'the-readscope-tour-and-accommodation-booking') => __('You see the ways to pay on the booking form before you send it.', 'the-readscope-tour-and-accommodation-booking'),
            __('Can I change my nights?', 'the-readscope-tour-and-accommodation-booking') => __('Yes, if the room is still free. Send us your booking code and the new dates.', 'the-readscope-tour-and-accommodation-booking'),
            __('Can I arrive late?', 'the-readscope-tour-and-accommodation-booking') => __('Yes. Tell us your arrival time in the booking form or by phone.', 'the-readscope-tour-and-accommodation-booking'),
        ];
    }
}
