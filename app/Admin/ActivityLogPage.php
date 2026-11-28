<?php

declare(strict_types=1);

namespace Readscope\Admin;

use Readscope\Services\AuditTrail;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Readscope → Activity Log: who did what, when, across all bookings and settings (roadmap 1.2.0).
 */
final class ActivityLogPage
{
    public const SLUG = 'readscope-activity-log';
    public const CAPABILITY = 'manage_readscope_settings';
    private const PER_PAGE = 50;

    public static function render(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'the-readscope-tour-and-accommodation-booking'), 403);
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only filters; current_user_can() is checked above.
        $filters = [
            'action'       => isset($_GET['log_action']) ? sanitize_key(wp_unslash($_GET['log_action'])) : '',
            'user_id'      => isset($_GET['log_user']) ? absint($_GET['log_user']) : 0,
            'booking_code' => isset($_GET['booking_code']) ? sanitize_text_field(wp_unslash($_GET['booking_code'])) : '',
            'from'         => isset($_GET['from']) ? sanitize_text_field(wp_unslash($_GET['from'])) : '',
            'to'           => isset($_GET['to']) ? sanitize_text_field(wp_unslash($_GET['to'])) : '',
            'scope'        => isset($_GET['scope']) && $_GET['scope'] === 'staff' ? 'staff' : '',
        ];
        $page = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $result  = AuditTrail::query($filters, $page, self::PER_PAGE);
        $actions = AuditTrail::actions();
        $staff   = get_users(['capability' => 'manage_readscope_bookings', 'fields' => ['ID', 'display_name'], 'number' => 200]);
        $pages   = (int) ceil($result['total'] / self::PER_PAGE);
        $days    = (int) apply_filters('readscope/audit_log/retention_days', AuditTrail::DEFAULT_RETENTION_DAYS);
        ?>
        <div class="wrap readscope-activity-log">
            <h1><?php esc_html_e('Activity Log', 'the-readscope-tour-and-accommodation-booking'); ?></h1>
            <p class="description">
                <?php esc_html_e('Who changed what and when: booking status, payments, notes, settings, exports and inquiries. Entries by customers or automatic jobs show no user.', 'the-readscope-tour-and-accommodation-booking'); ?>
                <?php if ($days > 0) : ?>
                    <?php
                    /* translators: %d: number of days */
                    echo esc_html(sprintf(__('Entries not tied to a booking are kept for %d days.', 'the-readscope-tour-and-accommodation-booking'), $days));
                    ?>
                <?php endif; ?>
            </p>

            <form method="get" class="readscope-log-filters" style="display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin:16px 0;">
                <input type="hidden" name="page" value="<?php echo esc_attr(self::SLUG); ?>">
                <p>
                    <label for="readscope-log-action"><?php esc_html_e('Action', 'the-readscope-tour-and-accommodation-booking'); ?></label><br>
                    <select name="log_action" id="readscope-log-action">
                        <option value=""><?php esc_html_e('All actions', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                        <?php foreach ($actions as $action) : ?>
                            <option value="<?php echo esc_attr($action); ?>" <?php selected($filters['action'], $action); ?>><?php echo esc_html(self::actionLabel($action)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="readscope-log-user"><?php esc_html_e('User', 'the-readscope-tour-and-accommodation-booking'); ?></label><br>
                    <select name="log_user" id="readscope-log-user">
                        <option value="0"><?php esc_html_e('Everyone', 'the-readscope-tour-and-accommodation-booking'); ?></option>
                        <?php foreach ($staff as $user) : ?>
                            <option value="<?php echo esc_attr((string) $user->ID); ?>" <?php selected($filters['user_id'], (int) $user->ID); ?>><?php echo esc_html($user->display_name); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p>
                    <label for="readscope-log-code"><?php esc_html_e('Booking code', 'the-readscope-tour-and-accommodation-booking'); ?></label><br>
                    <input type="text" name="booking_code" id="readscope-log-code" value="<?php echo esc_attr($filters['booking_code']); ?>" placeholder="TRV-…" size="16">
                </p>
                <p>
                    <label for="readscope-log-from"><?php esc_html_e('From', 'the-readscope-tour-and-accommodation-booking'); ?></label><br>
                    <input type="date" name="from" id="readscope-log-from" value="<?php echo esc_attr($filters['from']); ?>">
                </p>
                <p>
                    <label for="readscope-log-to"><?php esc_html_e('To', 'the-readscope-tour-and-accommodation-booking'); ?></label><br>
                    <input type="date" name="to" id="readscope-log-to" value="<?php echo esc_attr($filters['to']); ?>">
                </p>
                <p>
                    <label><input type="checkbox" name="scope" value="staff" <?php checked($filters['scope'], 'staff'); ?>> <?php esc_html_e('Staff actions only', 'the-readscope-tour-and-accommodation-booking'); ?></label>
                </p>
                <p>
                    <button type="submit" class="button"><?php esc_html_e('Filter', 'the-readscope-tour-and-accommodation-booking'); ?></button>
                    <a class="button-link" href="<?php echo esc_url(admin_url('admin.php?page=' . self::SLUG)); ?>"><?php esc_html_e('Reset', 'the-readscope-tour-and-accommodation-booking'); ?></a>
                </p>
            </form>

            <p class="readscope-log-count">
                <?php
                /* translators: %s: number of entries */
                echo esc_html(sprintf(_n('%s entry', '%s entries', $result['total'], 'the-readscope-tour-and-accommodation-booking'), number_format_i18n($result['total'])));
                ?>
            </p>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th scope="col" style="width:160px;"><?php esc_html_e('When', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                        <th scope="col" style="width:150px;"><?php esc_html_e('User', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                        <th scope="col" style="width:180px;"><?php esc_html_e('Action', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                        <th scope="col" style="width:140px;"><?php esc_html_e('Booking', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                        <th scope="col"><?php esc_html_e('Details', 'the-readscope-tour-and-accommodation-booking'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result['rows'] === []) : ?>
                        <tr><td colspan="5"><?php esc_html_e('No activity matches these filters.', 'the-readscope-tour-and-accommodation-booking'); ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($result['rows'] as $row) : ?>
                        <tr>
                            <td><?php echo esc_html(get_date_from_gmt((string) $row['created_at'], get_option('date_format') . ' ' . get_option('time_format'))); ?></td>
                            <td><?php echo esc_html(self::userLabel((int) $row['user_id'])); ?></td>
                            <td><code><?php echo esc_html(self::actionLabel((string) $row['action'])); ?></code></td>
                            <td>
                                <?php if (!empty($row['booking_code'])) : ?>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=readscope-bookings&s=' . rawurlencode((string) $row['booking_code']))); ?>"><?php echo esc_html((string) $row['booking_code']); ?></a>
                                <?php elseif ((int) $row['booking_id'] > 0) : ?>
                                    <?php
                                    /* translators: %d: booking ID */
                                    echo esc_html(sprintf(__('#%d (removed)', 'the-readscope-tour-and-accommodation-booking'), (int) $row['booking_id']));
                                    ?>
                                <?php else : ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?php echo nl2br(esc_html(self::detailsText((string) $row['details']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($pages > 1) : ?>
                <div class="tablenav"><div class="tablenav-pages">
                    <?php
                    echo wp_kses_post((string) paginate_links([
                        'base'    => add_query_arg('paged', '%#%'),
                        'format'  => '',
                        'current' => $page,
                        'total'   => $pages,
                    ]));
                    ?>
                </div></div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * "status_changed" → "Status changed".
     */
    public static function actionLabel(string $action): string
    {
        return ucfirst(str_replace('_', ' ', $action));
    }

    private static function userLabel(int $userId): string
    {
        if ($userId <= 0) {
            return __('Customer / system', 'the-readscope-tour-and-accommodation-booking');
        }
        $user = get_userdata($userId);

        return $user ? $user->display_name : sprintf(
            /* translators: %d: user ID */
            __('User #%d (deleted)', 'the-readscope-tour-and-accommodation-booking'),
            $userId
        );
    }

    /**
     * Booking creation stores JSON; show it as "key: value" lines.
     */
    private static function detailsText(string $details): string
    {
        $details = html_entity_decode($details, ENT_QUOTES, 'UTF-8');
        $json = json_decode($details, true);
        if (!is_array($json)) {
            return $details;
        }
        $lines = [];
        foreach ($json as $key => $value) {
            $lines[] = $key . ': ' . (is_array($value) ? implode(', ', array_map('strval', array_filter($value, 'is_scalar'))) : (string) $value);
        }

        return implode("\n", $lines);
    }
}
