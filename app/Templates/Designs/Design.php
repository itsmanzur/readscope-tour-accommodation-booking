<?php

declare(strict_types=1);

namespace Readscope\Templates\Designs;

use Readscope\Templates\Blocks;
use Readscope\Templates\Context;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * A ready-made website: the pages, their words and photos. How it looks is in assets/css/readscope-templates.css,
 * under the class rs-tpl-{slug}.
 *
 * Words are examples for the owner to change. They promise nothing the plugin does not do, and hold no invented
 * reviews or figures.
 *
 * @package Readscope\Templates\Designs
 */
abstract class Design
{
    abstract public function slug(): string;

    abstract public function name(): string;

    abstract public function description(): string;

    /**
     * What a business that fits this design sells: tours or hotels.
     */
    abstract public function sells(): string;

    /**
     * @return array{0: string, 1: string, 2: string} Button, button under the pointer, accent.
     */
    abstract public function colors(): array;

    /**
     * @return array<int, string> Parts of the homepage.
     */
    abstract protected function home(Context $site): array;

    /**
     * Photos of the inner pages: about and contact.
     *
     * @return array{about: array{0: string, 1: string}, contact: array{0: string, 1: string}} Photo and what it shows.
     */
    abstract protected function photos(): array;

    /**
     * Pages in menu order.
     *
     * @return array<string, array{title: string, slug: string}>
     */
    public function pages(): array
    {
        return [
            'home'         => ['title' => __('Home', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'home'],
            // Not "tours": WordPress shows its own list of all tours at that address.
            'tours'        => ['title' => __('Tours', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'all-tours'],
            'destinations' => ['title' => __('Destinations', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'destinations'],
            'about'        => ['title' => __('About us', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'about-us'],
            'contact'      => ['title' => __('Contact', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'contact'],
            'faq'          => ['title' => __('Questions & cancellation', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'questions-and-cancellation'],
            'bookings'     => ['title' => __('My bookings', 'the-readscope-tour-and-accommodation-booking'), 'slug' => 'my-bookings'],
        ];
    }

    /**
     * Block markup of one page, '' for an unknown page.
     */
    final public function content(string $page, Context $site): string
    {
        if (!isset($this->pages()[$page])) {
            return '';
        }

        $parts = match ($page) {
            'home'         => $this->home($site),
            'tours'        => $this->tours(),
            'rooms'        => $this->rooms(),
            'destinations' => $this->destinations($site),
            'about'        => $this->about($site),
            'contact'      => $this->contact($site),
            'faq'          => $this->faq($site),
            'bookings'     => $this->bookings($site),
            default        => [],
        };

        return implode("\n\n", array_filter($parts));
    }

    /**
     * A part of the page in this design's look.
     */
    protected function section(string $class, string ...$inner): string
    {
        return Blocks::section('rs-tpl-' . $this->slug() . ' ' . $class, ...$inner);
    }

    /**
     * Title and introduction at the top of an inner page.
     */
    protected function intro(string $title, string $text): string
    {
        return $this->section('rs-tpl-intro', Blocks::heading(1, $title), Blocks::text($text, 'rs-tpl-lead'));
    }

    /**
     * Heading of a part of the page, with a link to more on the other side.
     *
     * @param array<string, string> $link Text => address.
     */
    protected function head(string $title, string $text = '', array $link = []): string
    {
        return Blocks::group(
            'rs-tpl-head',
            Blocks::group('rs-tpl-head-text', Blocks::heading(2, $title), $text !== '' ? Blocks::text($text) : ''),
            $link !== [] ? Blocks::buttons($link) : ''
        );
    }

    /**
     * Short texts next to each other.
     *
     * @param array<string, string> $items Title => text.
     */
    protected function points(string $class, array $items): string
    {
        $points = [];
        foreach ($items as $title => $text) {
            $points[] = Blocks::group('rs-tpl-point', Blocks::heading(3, (string) $title), Blocks::text($text));
        }

        return Blocks::group($class, ...$points);
    }

    /**
     * Last part of a page: an invitation to write or call.
     */
    protected function invitation(Context $site, string $title, string $text): string
    {
        return $this->section(
            'rs-tpl-invite',
            Blocks::group(
                'rs-tpl-invite-box',
                Blocks::heading(2, $title),
                Blocks::text($text),
                Blocks::buttons([__('Send us a message', 'the-readscope-tour-and-accommodation-booking') => $site->url('contact')] + $this->callLink($site))
            )
        );
    }

    /**
     * @return array<string, string> Phone number => link that calls it, empty without a number.
     */
    protected function callLink(Context $site): array
    {
        $number = (string) preg_replace('/[^0-9+]/', '', $site->phone);

        return $number !== '' ? [$site->phone => 'tel:' . $number] : [];
    }

    /**
     * @return array<int, string>
     */
    protected function tours(): array
    {
        return [
            $this->intro(__('Find your tour', 'the-readscope-tour-and-accommodation-booking'), __('Filter by place, price or length. Open a tour to see the day plan and the free dates.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section('rs-tpl-list', Blocks::plugin('filter-search', ['type' => 'tour', 'columns' => 3])),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function rooms(): array
    {
        return [
            $this->intro(__('Our rooms', 'the-readscope-tour-and-accommodation-booking'), __('Open a room to see all its photos, choose your nights and book.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section('rs-tpl-list', Blocks::plugin('room-grid', ['count' => 12, 'columns' => 3])),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function destinations(Context $site): array
    {
        return [
            $this->intro(__('Where we go', 'the-readscope-tour-and-accommodation-booking'), __('Pick a place to see every tour we run there.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section('rs-tpl-places', Blocks::plugin('destination-tiles', ['count' => 12])),
            $this->invitation($site, __('Somewhere else in mind?', 'the-readscope-tour-and-accommodation-booking'), __('Tell us where and when. We will let you know what is possible.', 'the-readscope-tour-and-accommodation-booking')),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function about(Context $site): array
    {
        [$photo, $alt] = $this->photos()['about'];

        return [
            /* translators: %s: name of the business */
            $this->intro(sprintf(__('About %s', 'the-readscope-tour-and-accommodation-booking'), $site->name), __('Write here who you are and why you started. Two or three sentences are enough.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section(
                'rs-tpl-split',
                Blocks::photo($site->photo($photo), $alt, 'rs-tpl-photo'),
                Blocks::group(
                    'rs-tpl-split-text',
                    Blocks::heading(2, __('Travel is personal, so we are too', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::text(__('When you write to us, a person who knows the place answers. We tell you what a trip is really like: how far you walk, how early you get up and what is worth the money.', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::text(__('If something changes on the way, you have our number.', 'the-readscope-tour-and-accommodation-booking'))
                )
            ),
            $this->section(
                'rs-tpl-values',
                $this->points('rs-tpl-points', [
                    __('Clear prices', 'the-readscope-tour-and-accommodation-booking')   => __('You see the full price before you book, and what it includes.', 'the-readscope-tour-and-accommodation-booking'),
                    __('Honest advice', 'the-readscope-tour-and-accommodation-booking')  => __('If another trip or another season suits you better, we say so.', 'the-readscope-tour-and-accommodation-booking'),
                    __('Easy to reach', 'the-readscope-tour-and-accommodation-booking')  => __('Before, during and after your trip.', 'the-readscope-tour-and-accommodation-booking')
                ])
            ),
            $this->invitation($site, __('Questions before you book?', 'the-readscope-tour-and-accommodation-booking'), __('Write to us or call. We are happy to help.', 'the-readscope-tour-and-accommodation-booking')),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function contact(Context $site): array
    {
        [$photo, $alt] = $this->photos()['contact'];
        $call          = $this->callLink($site);

        return [
            $this->intro(__('Talk to us', 'the-readscope-tour-and-accommodation-booking'), __('Ask about a date, a group or a special wish. We answer by email.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section(
                'rs-tpl-split rs-tpl-contact',
                Blocks::group('rs-tpl-split-text', Blocks::plugin('contact-form')),
                Blocks::group(
                    'rs-tpl-contact-side',
                    Blocks::photo($site->photo($photo), $alt, 'rs-tpl-photo'),
                    $call !== [] ? Blocks::heading(3, __('Call us', 'the-readscope-tour-and-accommodation-booking')) : '',
                    $call !== [] ? Blocks::buttons($call) : '',
                    Blocks::heading(3, __('Already booked?', 'the-readscope-tour-and-accommodation-booking')),
                    Blocks::buttons([__('See my booking', 'the-readscope-tour-and-accommodation-booking') => $site->url('bookings')])
                )
            ),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function faq(Context $site): array
    {
        return [
            $this->intro(__('Questions & cancellation', 'the-readscope-tour-and-accommodation-booking'), __('What travelers ask us most, and what happens when plans change.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section('rs-tpl-faq', $this->points('rs-tpl-answers', $this->questions())),
            $this->section(
                'rs-tpl-faq rs-tpl-policy',
                Blocks::heading(2, __('Cancellation', 'the-readscope-tour-and-accommodation-booking')),
                Blocks::text(__('This is an example. Change it to the rules of your business before you take bookings.', 'the-readscope-tour-and-accommodation-booking')),
                $this->points('rs-tpl-points', [
                    __('7 days or more before', 'the-readscope-tour-and-accommodation-booking')  => __('You get the full amount back.', 'the-readscope-tour-and-accommodation-booking'),
                    __('2 to 6 days before', 'the-readscope-tour-and-accommodation-booking')     => __('You get half of the amount back.', 'the-readscope-tour-and-accommodation-booking'),
                    __('Less than 48 hours', 'the-readscope-tour-and-accommodation-booking')     => __('We cannot give money back, but ask us about another date.', 'the-readscope-tour-and-accommodation-booking')
                ])
            ),
            $this->invitation($site, __('Did not find your answer?', 'the-readscope-tour-and-accommodation-booking'), __('Write to us or call. We are happy to help.', 'the-readscope-tour-and-accommodation-booking')),
        ];
    }

    /**
     * @return array<string, string> Question => answer.
     */
    protected function questions(): array
    {
        return [
            __('How do I book?', 'the-readscope-tour-and-accommodation-booking') => __('Open a tour, choose a free date and the number of travelers, and send the form. You get an email with your booking code.', 'the-readscope-tour-and-accommodation-booking'),
            __('How do I pay?', 'the-readscope-tour-and-accommodation-booking') => __('You see the ways to pay on the booking form before you send it.', 'the-readscope-tour-and-accommodation-booking'),
            __('Can I change my booking?', 'the-readscope-tour-and-accommodation-booking') => __('Yes, if the new date is still free. Send us your booking code and the date you want.', 'the-readscope-tour-and-accommodation-booking'),
            __('Can you plan a trip for our group?', 'the-readscope-tour-and-accommodation-booking') => __('Yes. Tell us how many you are, when you want to travel and what you like.', 'the-readscope-tour-and-accommodation-booking'),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function bookings(Context $site): array
    {
        return [
            $this->intro(__('My bookings', 'the-readscope-tour-and-accommodation-booking'), __('See your trips, download your voucher or ask for a change.', 'the-readscope-tour-and-accommodation-booking')),
            $this->section('rs-tpl-list', Blocks::plugin('my-bookings')),
        ];
    }
}
