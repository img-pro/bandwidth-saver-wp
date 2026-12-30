<?php
/**
 * ImgPro CDN Admin Interface
 *
 * @package ImgPro_CDN
 * @since   0.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Settings page under Settings > Bandwidth Saver
 *
 * Built from core's settings screens (Settings > Media is the model):
 * sections of h2.title and form-table, core notices and buttons, and a
 * form saved with Save Changes.
 *
 * @since 0.1.0
 */
class ImgPro_CDN_Admin {

    /**
     * Settings page slug
     *
     * @since 2.0.0
     * @var string
     */
    const PAGE_SLUG = 'imgpro-cdn-settings';

    /**
     * admin-post action and nonce of the settings form
     *
     * @since 2.0.0
     * @var string
     */
    const SAVE_ACTION = 'imgpro_cdn_save_settings';

    /**
     * Transient caching the img.pro usage response
     *
     * @since 2.0.0
     * @var string
     */
    const USAGE_TRANSIENT = 'imgpro_cdn_usage';

    /**
     * Value cached in the usage transient when img.pro could not be reached
     *
     * @since 2.0.0
     * @var string
     */
    const USAGE_UNAVAILABLE = 'unavailable';

    /**
     * Settings instance
     *
     * @since 0.1.0
     * @var ImgPro_CDN_Settings
     */
    private $settings;

    /**
     * Sync instance
     *
     * @since 2.0.0
     * @var ImgPro_CDN_Sync
     */
    private $sync;

    /**
     * Sync status read for this page load, shared by its script and its markup
     *
     * @since 2.0.0
     * @var array|null
     */
    private $page_status = null;

    /**
     * Constructor
     *
     * @since 0.1.0
     * @param ImgPro_CDN_Settings $settings Settings instance.
     * @param ImgPro_CDN_Sync     $sync     Sync instance.
     */
    public function __construct(ImgPro_CDN_Settings $settings, ImgPro_CDN_Sync $sync) {
        $this->settings = $settings;
        $this->sync = $sync;
    }

    /**
     * Register admin hooks
     *
     * @since 0.1.0
     * @return void
     */
    public function register_hooks() {
        add_action('admin_menu', [$this, 'add_menu_page']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('admin_notices', [$this, 'render_upgrade_notice']);
        add_action('admin_post_' . self::SAVE_ACTION, [$this, 'save_settings']);
    }

    /**
     * Add admin menu page
     *
     * @since 0.1.0
     * @return void
     */
    public function add_menu_page() {
        $hook = add_options_page(
            esc_html__('Bandwidth Saver', 'bandwidth-saver'),
            esc_html__('Bandwidth Saver', 'bandwidth-saver'),
            ImgPro_CDN_Security::menu_capability(),
            self::PAGE_SLUG,
            [$this, 'render_settings_page']
        );
        if ($hook) {
            add_action('load-' . $hook, [$this, 'lift_lapsed_quota_pause']);
            add_action('load-' . $hook, [$this, 'add_help_tabs']);
        }
    }

    /**
     * Enqueue admin assets on the settings page only
     *
     * @since 0.1.0
     * @param string $hook Current admin page hook.
     * @return void
     */
    public function enqueue_admin_assets($hook) {
        if ('settings_page_' . self::PAGE_SLUG !== $hook) {
            return;
        }

        wp_register_style('imgpro-cdn-admin', false, [], IMGPRO_CDN_VERSION);
        // Count cells start at the top, so a value lines up with its label
        // whether or not a description follows it
        wp_add_inline_style('imgpro-cdn-admin', '#imgpro-remove-all{margin-left:8px}.imgpro-failures code{word-break:break-all}.form-table.imgpro-counts td{vertical-align:top}');
        wp_enqueue_style('imgpro-cdn-admin');

        wp_enqueue_script(
            'imgpro-cdn-admin',
            IMGPRO_CDN_PLUGIN_URL . 'admin/js/imgpro-cdn-admin.js',
            ['wp-a11y'],
            IMGPRO_CDN_VERSION,
            true
        );

        $status = $this->settings->is_connected() ? $this->page_status() : null;
        wp_localize_script('imgpro-cdn-admin', 'imgproCdnAdmin', [
            'ajaxUrl'   => admin_url('admin-ajax.php'),
            'nonces'    => ImgPro_CDN_Security::get_all_nonces(),
            'connected' => $this->settings->is_connected(),
            'status'    => $status,
            'i18n'      => [
                'connecting'        => __('Checking your key…', 'bandwidth-saver'),
                'connect'           => __('Connect', 'bandwidth-saver'),
                'genericError'      => __('Something went wrong. Please try again.', 'bandwidth-saver'),
                'sessionExpired'    => __('Your session has expired. Reload this page to continue.', 'bandwidth-saver'),
                'retried'           => __('Failed files queued for copying again.', 'bandwidth-saver'),
                'confirmDisconnect' => $this->settings->get('removing')
                    ? __('Stop deleting and disconnect? Images not deleted yet stay in your img.pro project.', 'bandwidth-saver')
                    : __('Stop serving images from img.pro? Your images stay in your img.pro project.', 'bandwidth-saver'),
                'confirmRemove'     => __('Delete every image this site uploaded to img.pro, then disconnect? This cannot be undone.', 'bandwidth-saver'),
            ],
        ]);
    }

    /**
     * Save the settings form, then return to the page
     *
     * Core prints "Settings saved." on a settings page loaded with
     * updated=1.
     *
     * @since 2.0.0
     * @return void
     */
    public function save_settings() {
        check_admin_referer(self::SAVE_ACTION);
        if (!ImgPro_CDN_Security::current_user_can()) {
            wp_die(esc_html__('Sorry, you are not allowed to manage these options.', 'bandwidth-saver'), 403);
        }

        $args = ['page' => self::PAGE_SLUG];
        $this->settings->refresh();
        // Serving cannot start without a key, or while images are being deleted
        if ($this->settings->is_connected() && !$this->settings->get('removing')) {
            $was_remote = (bool) $this->settings->get('remote');
            $remote     = isset($_POST['remote']) && '1' === sanitize_text_field(wp_unslash($_POST['remote']));
            $this->settings->update([
                'enabled' => isset($_POST['enabled']) && '1' === sanitize_text_field(wp_unslash($_POST['enabled'])),
                'remote'  => $remote,
            ]);
            // Turned off: nothing more is imported from other websites, and
            // copies made stay. Only on the change, which is what the setting
            // controls; the worker drops any import queued after it.
            if ($was_remote && !$remote) {
                ImgPro_CDN_Files::forget_remote_queue();
            }
            $args['updated'] = 1;
        }

        wp_safe_redirect(add_query_arg($args, admin_url('options-general.php')));
        exit;
    }

    /**
     * Tell sites upgrading from 1.x that they need to connect img.pro
     *
     * Shown on the dashboard and plugins screens until a key is connected
     * or the notice is dismissed by visiting the settings page.
     *
     * @since 2.0.0
     * @return void
     */
    public function render_upgrade_notice() {
        if (!get_option(ImgPro_CDN_Core::UPGRADE_NOTICE_OPTION) || !ImgPro_CDN_Security::current_user_can()) {
            return;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || !in_array($screen->id, ['dashboard', 'plugins'], true)) {
            return;
        }

        ?>
        <div class="notice notice-warning">
            <p>
                <strong><?php esc_html_e('Bandwidth Saver 2.0 now serves images from your own img.pro project.', 'bandwidth-saver'); ?></strong>
                <?php esc_html_e('Bandwidth Saver no longer uses the old managed CDN or a self-hosted Cloudflare Worker, so your images load from your own server until you connect an img.pro API key. If you use a page cache, clear it, since cached pages still point to the old CDN.', 'bandwidth-saver'); ?>
                <a href="<?php echo esc_url(admin_url('options-general.php?page=' . self::PAGE_SLUG)); ?>"><?php esc_html_e('Connect img.pro', 'bandwidth-saver'); ?></a>
            </p>
        </div>
        <?php
    }

    /**
     * Resume copying when the project has room again
     *
     * The worker checks a full project only now and then; the project's owner may
     * have just upgraded it, deletions freed room, or a new month started.
     * The page then shows the state as it is rather than a pause that no
     * longer applies. A pause that began a moment ago stands (see
     * ImgPro_CDN_Sync::refused_just_now()). Sizes that wait for
     * transformations are queued again the same way.
     *
     * @since 2.0.0
     * @return void
     */
    public function lift_lapsed_quota_pause() {
        if (!ImgPro_CDN_Security::current_user_can() || !$this->settings->is_connected()) {
            return;
        }
        $sizes = ImgPro_CDN_Files::get_counts()[ImgPro_CDN_Files::STATUS_WAITING] > 0;
        $quota = ImgPro_CDN_Settings::PAUSE_QUOTA === $this->settings->get('pause_reason') && !ImgPro_CDN_Sync::refused_just_now();
        if (!$sizes && !$quota) {
            return;
        }

        // Read again: this visit may follow a change on img.pro. A failure
        // stays cached for its minute (see get_usage()).
        if (is_array(get_transient(self::USAGE_TRANSIENT))) {
            delete_transient(self::USAGE_TRANSIENT);
        }
        $usage = self::get_usage($this->settings);

        // No answer from img.pro says nothing of transformations
        if ($sizes && is_array($usage) && ImgPro_CDN_Sync::release_sizes(ImgPro_CDN_Sync::sizes_state($usage)) > 0) {
            ImgPro_CDN_Sync::schedule_soon();
        }
        if ($quota && ImgPro_CDN_Sync::has_room($usage)) {
            $this->sync->resume();
        }
    }

    /**
     * Help tabs of the settings page
     *
     * @since 2.0.0
     * @return void
     */
    public function add_help_tabs() {
        $screen = get_current_screen();

        $screen->add_help_tab([
            'id'      => 'overview',
            'title'   => __('Overview', 'bandwidth-saver'),
            'content' =>
                '<p>' . esc_html__('Bandwidth Saver serves the images on your pages from your own img.pro project, so they load from img.pro\'s global network instead of your server. Your original files stay on your server.', 'bandwidth-saver') . '</p>' .
                '<p>' . esc_html__('An image is copied to your project the first time a page shows it. Until its copy is ready, the page loads it from your server. Images no page shows are not copied unless you copy them from the Media Library, so until then they use none of your project\'s images.', 'bandwidth-saver') . '</p>' .
                '<p>' . esc_html__('Images your posts load from other websites, such as an earlier domain of this site or an image inserted from a URL, are copied the same way: img.pro fetches each one from its address the first time a page shows it. The Images from other websites setting on this screen turns this off.', 'bandwidth-saver') . '</p>' .
                '<p>' . esc_html(self::sizes_text(self::get_usage($this->settings))) . '</p>' .
                '<p>' . esc_html__('The project\'s plan sets how many images it keeps, and how many new images and transformations it takes in a month. Sites connected to the same project share them.', 'bandwidth-saver') . '</p>',
        ]);

        $strong = ['strong' => []];
        $screen->add_help_tab([
            'id'      => 'troubleshooting',
            'title'   => __('Troubleshooting', 'bandwidth-saver'),
            'content' =>
                '<p>' . wp_kses(__('<strong>An image still loads from your server.</strong> Its copy may be queued, or the page may come from a page cache saved before the copy existed. Bandwidth Saver changes images in post content, widgets, featured images and images output with wp_get_attachment_image(). Images whose URL a theme or plugin reads directly, such as images in theme CSS, in the page head (social sharing images) or added by scripts, keep their server address; copy them in the Media Library and use their img.pro URL.', 'bandwidth-saver'), $strong) . '</p>' .
                /* translators: %s: Label of the Retry failed files button. */
                '<p>' . wp_kses(sprintf(__('<strong>Copy failed.</strong> Recent failures shows the reason for each file. Once the cause is fixed, click %s.', 'bandwidth-saver'), __('Retry failed files', 'bandwidth-saver')), $strong) . '</p>' .
                /* translators: %s: Label of the Try again now button. */
                '<p>' . wp_kses(sprintf(__('<strong>img.pro is busy.</strong> Copying tries again on its own. Click %s to try at once.', 'bandwidth-saver'), __('Try again now', 'bandwidth-saver')), $strong) . '</p>' .
                /* translators: %s: Label of the Disconnect and keep images button. */
                '<p>' . wp_kses(sprintf(__('<strong>A copy of this site.</strong> If this site is a staging copy of another site, click %s. While connected, deleting media here also deletes the other site\'s images from img.pro. Connecting again afterwards gives the copy its own label and its own copies.', 'bandwidth-saver'), __('Disconnect and keep images', 'bandwidth-saver')), $strong) . '</p>',
        ]);

        $screen->set_help_sidebar(
            '<p><strong>' . esc_html__('For more information:', 'bandwidth-saver') . '</strong></p>' .
            '<p><a href="' . esc_url(ImgPro_CDN_Settings::DASHBOARD_URL) . '">' . esc_html__('Your img.pro projects', 'bandwidth-saver') . '</a></p>' .
            '<p><a href="' . esc_url(ImgPro_CDN_Settings::PRICING_URL) . '">' . esc_html__('img.pro plans', 'bandwidth-saver') . '</a></p>' .
            '<p><a href="https://wordpress.org/support/plugin/bandwidth-saver/">' . esc_html__('Support forums', 'bandwidth-saver') . '</a></p>'
        );
    }

    /**
     * Cached img.pro usage, refreshed every minute
     *
     * Failures are cached for a minute too, so a slow or unreachable
     * img.pro holds up at most one request a minute, not every page load
     * and sync step.
     *
     * @since 2.0.0
     * @param ImgPro_CDN_Settings $settings Settings instance.
     * @return array|null Usage object, or null when unavailable.
     */
    public static function get_usage($settings) {
        $cached = get_transient(self::USAGE_TRANSIENT);
        if (is_array($cached)) {
            return $cached;
        }
        if (self::USAGE_UNAVAILABLE === $cached) {
            return null;
        }

        $api = new ImgPro_CDN_API($settings->get_api_key());
        $usage = $api->get_usage();
        if (is_wp_error($usage)) {
            set_transient(self::USAGE_TRANSIENT, self::USAGE_UNAVAILABLE, MINUTE_IN_SECONDS);
            return null;
        }

        set_transient(self::USAGE_TRANSIENT, $usage, MINUTE_IN_SECONDS);
        return $usage;
    }

    /**
     * Images stored in the project and the plan's limit
     *
     * @since 2.0.0
     * @param array|null $usage Usage object.
     * @return array{used: int|null, limit: int|null}
     */
    public static function get_image_counts($usage) {
        if (!is_array($usage)) {
            return ['used' => null, 'limit' => null];
        }
        $used  = $usage['limits']['images']['used'] ?? ($usage['totals']['images_stored'] ?? null);
        $limit = $usage['limits']['images']['limit'] ?? null;
        // Unlimited has no limit, whatever a response may carry
        if ('unlimited' === ($usage['plan'] ?? '')) {
            $limit = null;
        }

        return [
            'used'  => null === $used ? null : (int) $used,
            'limit' => null === $limit ? null : (int) $limit,
        ];
    }

    /**
     * New images the project added this month and how many its plan includes
     *
     * @since 2.0.3
     * @param array|null $usage Usage object.
     * @return array{used: int|null, limit: int|null} Nulls when the usage says nothing of the month.
     */
    private static function get_month_counts($usage) {
        $used     = $usage['month']['new_images']['used'] ?? null;
        $included = $usage['month']['new_images']['included'] ?? null;
        if (null === $used || null === $included) {
            return ['used' => null, 'limit' => null];
        }
        return ['used' => (int) $used, 'limit' => (int) $included];
    }

    /**
     * "1,234 of 10,000" style text for the project's image count
     *
     * @since 2.0.0
     * @param array|null $usage Usage object.
     * @return string
     */
    public static function format_image_counts($usage) {
        $counts = self::get_image_counts($usage);
        if (null !== $counts['used'] && null !== $counts['limit']) {
            return self::format_counts($counts);
        }
        if (null !== $counts['used']) {
            return number_format_i18n($counts['used']);
        }
        return __('Not available', 'bandwidth-saver');
    }

    /**
     * "640 of 10,000" style text for the new images of the month
     *
     * @since 2.0.3
     * @param array|null $usage Usage object.
     * @return string|null Null when the usage says nothing of the month.
     */
    public static function format_month_counts($usage) {
        return self::format_month_line(self::get_month_counts($usage));
    }

    /**
     * What the project used this month of something its plan includes
     *
     * @since 2.1.0
     * @param array{used: int|null, limit: int|null} $counts Counts.
     * @return string|null Null when there is nothing to tell.
     */
    private static function format_month_line($counts) {
        if (null === $counts['used']) {
            return null;
        }
        if ($counts['used'] > $counts['limit']) {
            // The project went past the plan's number, or the plan was larger earlier this month
            /* translators: 1: Number used this month, 2: How many the plan includes. */
            return sprintf(__('%1$s (%2$s included)', 'bandwidth-saver'), number_format_i18n($counts['used']), number_format_i18n($counts['limit']));
        }
        return self::format_counts($counts);
    }

    /**
     * How the sizes WordPress makes count in the project
     *
     * It depends on whether the project has transformations, so a project that is
     * not known yet, or cannot be asked right now, gets both answers.
     *
     * @since 2.1.0
     * @param array|null $usage Usage object, or null when it is not known.
     * @return string
     */
    public static function sizes_text($usage) {
        if (!is_array($usage)) {
            return __('WordPress stores each image in several sizes. If your project has transformations, a JPEG or WebP photo is one image, and each smaller size img.pro makes of it is one transformation. In a project without them, such as a free one, each size a page shows is one image. Cropped sizes, and every size of a PNG, GIF, AVIF or lossless WebP, are always one image each.', 'bandwidth-saver');
        }
        if (ImgPro_CDN_Sync::SIZES_NONE === ImgPro_CDN_Sync::sizes_state($usage)) {
            return __('WordPress stores each image in several sizes. Each size a page shows is copied as a file of its own, and is one image in your project.', 'bandwidth-saver');
        }
        return __('WordPress stores each image in several sizes. A JPEG or WebP photo is copied once, at its full size, and img.pro makes its smaller sizes from that copy as pages show them: the photo is one image in your project, and each size img.pro makes is one transformation. Cropped sizes, and every size of a PNG, GIF, AVIF or lossless WebP, are copied as they are, one image each.', 'bandwidth-saver');
    }

    /**
     * Transformations the project used this month and how many its plan includes
     *
     * @since 2.1.0
     * @param array|null $usage Usage object.
     * @return array{used: int|null, limit: int|null} Nulls when the project has none.
     */
    private static function get_transform_counts($usage) {
        if (ImgPro_CDN_Sync::SIZES_NONE === ImgPro_CDN_Sync::sizes_state($usage)) {
            return ['used' => null, 'limit' => null];
        }
        $line = $usage['month']['transforms'];
        return ['used' => (int) ($line['used'] ?? 0), 'limit' => (int) ($line['included'] ?? 0)];
    }

    /**
     * "640 of 1,000" style text for the transformations of the month
     *
     * @since 2.1.0
     * @param array|null $usage Usage object.
     * @return string|null Null when the project has none.
     */
    public static function format_transform_counts($usage) {
        return self::format_month_line(self::get_transform_counts($usage));
    }

    /**
     * What to say when the month's transformations run out, or are about to
     *
     * Every size a page shows for the first time uses one, so this is what a
     * growing site meets first, and the only sign of it: images keep loading
     * from the server, and nothing fails.
     *
     * @since 2.1.0
     * @param array|null $usage Usage object.
     * @return string Empty while there are plenty, or the project has none.
     */
    public static function transform_message($usage) {
        $counts = self::get_transform_counts($usage);
        if (null === $counts['used']) {
            return '';
        }
        $on    = !empty($usage['month']['transforms']['add_on']);
        $spent = self::spent($usage);
        $date  = self::month_reset_date($usage);

        if (ImgPro_CDN_Sync::SIZES_OPEN === ImgPro_CDN_Sync::sizes_state($usage)) {
            // With the add-on on and money left, the month goes on past its number
            $left = $on && !$spent && self::takes_extras($usage) ? null : self::room_near_limit($counts);
            if (null === $left) {
                return '';
            }
            /* translators: 1: Number of transformations, 2: Date. */
            $reached = sprintf(_n('img.pro can make %1$s more size of your photos this month. After that, sizes it has not made yet load from your server until %2$s.', 'img.pro can make %1$s more sizes of your photos this month. After that, sizes it has not made yet load from your server until %2$s.', $left, 'bandwidth-saver'), number_format_i18n($left), $date);
            return trim($reached . ' ' . self::transform_step($usage, $spent));
        }

        if ($on && $spent && !empty($usage['month']['spending_limit_cents'])) {
            /* translators: %s: Number of transformations. */
            $reached = sprintf(_n('Your project has used %s transformation this month and is at its spending limit.', 'Your project has used %s transformations this month and is at its spending limit.', $counts['used'], 'bandwidth-saver'), number_format_i18n($counts['used']));
        } else {
            /* translators: %s: Number of transformations the project's plan includes each month. */
            $reached = sprintf(_n('Your project has used its %s transformation of this month.', 'Your project has used its %s transformations of this month.', $counts['limit'], 'bandwidth-saver'), number_format_i18n($counts['limit']));
        }
        /* translators: %s: Date. */
        $until = sprintf(__('Sizes of your photos that img.pro has not made yet load from your server until %s, and are made then on their own.', 'bandwidth-saver'), $date);
        return trim(implode(' ', [$reached, $until, self::transform_step($usage, $spent)]));
    }

    /**
     * Whether the project's add-ons have used up its spending limit
     *
     * One limit covers every add-on, so others can use it up while one is
     * off. img.pro stops at the exact sum, and tells each add-on's cost in
     * whole cents, rounded down: up to 2 of them may be missing here. The
     * limit is null until the project sets one, which counts as zero.
     *
     * @since 2.1.0
     * @param array $usage Usage object.
     * @return bool True also when there is no limit to spend.
     */
    private static function spent($usage) {
        $month = $usage['month'];
        return (int) ($month['cost_cents'] ?? 0) + 2 >= (int) ($month['spending_limit_cents'] ?? 0);
    }

    /**
     * Whether the project's plan can go past what it includes in a month
     *
     * Growth and Unlimited. On img.pro, Start takes a spending limit too now,
     * but it is not counted here: near its numbers it is warned even with a
     * limit set.
     *
     * @since 2.1.0
     * @param array $usage Usage object.
     * @return bool
     */
    private static function takes_extras($usage) {
        return in_array($usage['plan'] ?? '', ['growth', 'unlimited'], true);
    }

    /**
     * What the project's team can do on img.pro for more transformations
     *
     * Never to turn the add-on on: a project has none while it is off, so its
     * sizes are uploaded and nothing here is said (see
     * ImgPro_CDN_Sync::sizes_state()).
     *
     * @since 2.1.0
     * @param array $usage Usage object.
     * @param bool  $spent See spent().
     * @return string Empty when only the next month helps.
     */
    private static function transform_step($usage, $spent) {
        if (!self::takes_extras($usage)) {
            return __('For more, the project\'s Owner or an Admin can set or raise its spending limit in its Settings on img.pro.', 'bandwidth-saver');
        }
        if (!$spent) {
            // There is money left, but the plan takes none now (a payment
            // failed, say): only the day is sure
            return '';
        }
        return empty($usage['month']['spending_limit_cents'])
            ? __('For more, the project\'s Owner or an Admin can set a spending limit in its Settings on img.pro.', 'bandwidth-saver')
            : __('For more, the project\'s Owner or an Admin can raise its spending limit in its Settings on img.pro.', 'bandwidth-saver');
    }

    /**
     * "1,234 of 10,000" style text for a number and its limit
     *
     * @since 2.0.3
     * @param array{used: int, limit: int} $counts Counts.
     * @return string
     */
    private static function format_counts($counts) {
        /* translators: 1: Number of images, 2: Plan limit. */
        return sprintf(__('%1$s of %2$s', 'bandwidth-saver'), number_format_i18n($counts['used']), number_format_i18n($counts['limit']));
    }

    /**
     * Name of an img.pro plan
     *
     * @since 2.0.1
     * @param array|null $usage Usage object.
     * @return string Empty for a plan this version does not know, or no usage.
     */
    private static function get_plan_name($usage) {
        $names = [
            'free'      => __('Free', 'bandwidth-saver'),
            'start'     => __('Start', 'bandwidth-saver'),
            'growth'    => __('Growth', 'bandwidth-saver'),
            'unlimited' => __('Unlimited', 'bandwidth-saver'),
        ];
        $plan = is_array($usage) ? (string) ($usage['plan'] ?? '') : '';

        return $names[$plan] ?? '';
    }

    /**
     * Why copying is paused
     *
     * @since 2.0.0
     * @param string     $reason PAUSE_* constant.
     * @param array|null $usage  Usage object, for the plan and its limits.
     * @param bool       $short  Fewer words, for the Media Library, instead
     *                           of the settings page's full explanation.
     * @return string Empty for an unknown reason.
     */
    public static function pause_message($reason, $usage, $short = false) {
        if (ImgPro_CDN_Settings::PAUSE_QUOTA === $reason && ImgPro_CDN_Sync::has_room($usage)) {
            // The project was upgraded, deletions freed room, or a new month started since copying paused
            if ($short) {
                return __('Your img.pro project was at its plan\'s limit when Bandwidth Saver last copied an image, and it has room again.', 'bandwidth-saver');
            }
            /* translators: %s: Label of the Try again now button. */
            return sprintf(__('Your img.pro project was at its plan\'s limit when Bandwidth Saver last copied an image, and it has room again. Click %s to copy again.', 'bandwidth-saver'), __('Try again now', 'bandwidth-saver'));
        }
        if (ImgPro_CDN_Settings::PAUSE_QUOTA === $reason) {
            return self::limit_message($usage, $short);
        }

        // img.pro's own words where it has them: a block names no actor and
        // no reason, and a pause is something the project's owner or an admin did.
        // A key gets the same answer for a paused project and a blocked one, so
        // PAUSE_APP covers both.
        if ($short) {
            $messages = [
                ImgPro_CDN_Settings::PAUSE_AUTH     => __('img.pro did not accept Bandwidth Saver\'s API key, so no images are copied.', 'bandwidth-saver'),
                ImgPro_CDN_Settings::PAUSE_APP      => __('Your img.pro project is paused or unavailable, so no images are copied.', 'bandwidth-saver'),
                ImgPro_CDN_Settings::PAUSE_BLOCKED  => __('This img.pro project is unavailable right now. Write to support@img.pro.', 'bandwidth-saver'),
                ImgPro_CDN_Settings::PAUSE_DELETING => __('This project\'s images are being deleted on img.pro, so it takes no new ones.', 'bandwidth-saver'),
            ];
        } else {
            $messages = [
                ImgPro_CDN_Settings::PAUSE_AUTH     => __('img.pro did not accept your API key, or the key cannot upload. Paste a key with Read and Write permission below.', 'bandwidth-saver'),
                /* translators: %s: Label of the Try again now button. */
                ImgPro_CDN_Settings::PAUSE_APP      => sprintf(__('Your img.pro project is paused or unavailable, and its API keys stop working while it is. Open the project on img.pro to see which, and once it is active again, click %s.', 'bandwidth-saver'), __('Try again now', 'bandwidth-saver')),
                ImgPro_CDN_Settings::PAUSE_BLOCKED  => __('This img.pro project is unavailable right now. Write to support@img.pro.', 'bandwidth-saver'),
                ImgPro_CDN_Settings::PAUSE_DELETING => __('This project\'s images are being deleted on img.pro, so it takes no new ones. Connect a key from another project below.', 'bandwidth-saver'),
            ];
        }
        return $messages[$reason] ?? '';
    }

    /**
     * Which limit of its plan the project reached, and what to do about it
     *
     * Names the plan the project is on, never the ones above it: img.pro may
     * change what it sells, and the project's Settings show the plans that have
     * room. With both limits reached it tells the one on the images kept,
     * since an upgrade fixes that one and waiting for the month does not.
     *
     * @since 2.0.3
     * @param array|null $usage Usage object of a project without room, or null when img.pro did not answer.
     * @param bool       $short See pause_message().
     * @return string
     */
    private static function limit_message($usage, $short) {
        if (is_array($usage) && ImgPro_CDN_Sync::can_keep_more($usage)) {
            return self::month_message($usage, $short);
        }

        $plan  = self::get_plan_name($usage);
        $limit = self::get_image_counts($usage)['limit'];

        if (!is_array($usage)) {
            $reached = __('Your img.pro project is at a limit of its plan.', 'bandwidth-saver');
            $step    = __('The project\'s Owner or an Admin can make room in its Settings on img.pro.', 'bandwidth-saver');
        } else {
            $reached = __('Your img.pro project is at its plan\'s limit of images.', 'bandwidth-saver');
            if ('' !== $plan && null !== $limit) {
                /* translators: 1: Name of the project's plan, 2: The plan's image limit. */
                $reached = sprintf(__('Your img.pro project is at the %1$s limit of %2$s images.', 'bandwidth-saver'), $plan, number_format_i18n($limit));
            }
            // Deleting media does not help once the month's new images are used up too
            $step = !$short && ImgPro_CDN_Sync::can_add_more($usage)
                ? __('The project\'s Owner or an Admin can upgrade it in its Settings on img.pro, or you can delete media you no longer use in WordPress, which deletes its copies too.', 'bandwidth-saver')
                : __('The project\'s Owner or an Admin can upgrade it in its Settings on img.pro.', 'bandwidth-saver');
        }

        if ($short) {
            return implode(' ', [$reached, __('New images keep loading from their original address.', 'bandwidth-saver'), $step]);
        }
        return implode(' ', [$reached, self::address_text(), $step, __('Copying starts again on its own once the project has room.', 'bandwidth-saver')]);
    }

    /**
     * What to say once the project added all the new images it can this month
     *
     * Never suggests deleting media: a deleted image gives nothing back in
     * the month.
     *
     * @since 2.0.3
     * @param array $usage Usage object.
     * @param bool  $short See pause_message().
     * @return string
     */
    private static function month_message($usage, $short) {
        $month  = $usage['month'];
        $counts = self::get_month_counts($usage);
        $on     = !empty($month['new_images']['add_on']);
        $limit  = (int) ($month['spending_limit_cents'] ?? 0);
        $spent  = self::spent($usage);
        $larger = self::takes_extras($usage);

        if ($on && $spent && $limit > 0) {
            /* translators: %s: Number of images. */
            $reached = sprintf(_n('Your img.pro project has added %s new image this month and is at its spending limit.', 'Your img.pro project has added %s new images this month and is at its spending limit.', (int) $counts['used'], 'bandwidth-saver'), number_format_i18n((int) $counts['used']));
            $step    = __('To copy sooner, the project\'s Owner or an Admin can raise its spending limit in its Settings on img.pro.', 'bandwidth-saver');
        } else {
            /* translators: %s: Number of new images the project's plan includes each month. */
            $reached = sprintf(_n('Your img.pro project has added its %s new image of this month.', 'Your img.pro project has added its %s new images of this month.', (int) $counts['limit'], 'bandwidth-saver'), number_format_i18n((int) $counts['limit']));
            if ($larger && $on && !$spent) {
                // The Uploads add-on is on and has money left, but the plan
                // takes none now (a payment failed, say): only the day is sure
                $step = '';
            } elseif ($larger && $on) {
                $step = __('To copy sooner, the project\'s Owner or an Admin can set a spending limit in its Settings on img.pro.', 'bandwidth-saver');
            } elseif ($larger) {
                $step = $spent
                    ? __('To copy sooner, the project\'s Owner or an Admin can turn on the Uploads add-on and raise the spending limit in its Settings on img.pro.', 'bandwidth-saver')
                    : __('To copy sooner, the project\'s Owner or an Admin can turn on the Uploads add-on in its Settings on img.pro.', 'bandwidth-saver');
            } elseif ('start' === ($usage['plan'] ?? '')) {
                // The larger plans include the same new images, so only a
                // spending limit helps
                $step = __('To copy sooner, the project\'s Owner or an Admin can set a spending limit in its Settings on img.pro.', 'bandwidth-saver');
            } else {
                $step = __('To copy sooner, the project\'s Owner or an Admin can upgrade it in its Settings on img.pro.', 'bandwidth-saver');
            }
        }

        $date = self::month_reset_date($usage);
        if ($short) {
            /* translators: %s: Date. */
            $sentences = [$reached, sprintf(__('New ones keep loading from their original address until %s.', 'bandwidth-saver'), $date), $step];
        } else {
            /* translators: %s: Date. */
            $sentences = [$reached, self::address_text(), sprintf(__('Copying starts again on its own on %s.', 'bandwidth-saver'), $date), $step];
        }
        return trim(implode(' ', $sentences));
    }

    /**
     * Where images load from while the project is at a limit
     *
     * @since 2.0.3
     * @return string
     */
    private static function address_text() {
        return __('Images already on img.pro keep loading from it, and new ones keep loading from their original address.', 'bandwidth-saver');
    }

    /**
     * Day the project can add new images again, in the site's language and format
     *
     * img.pro's months are UTC's, so the day is told in UTC: in a time zone
     * of the Americas it would be the last of the month.
     *
     * @since 2.0.3
     * @param array $usage Usage object.
     * @return string
     */
    private static function month_reset_date($usage) {
        $time = strtotime((string) ($usage['month']['resets_at'] ?? ''));
        if (!$time) {
            $time = gmmktime(0, 0, 0, (int) gmdate('n') + 1, 1);
        }
        return (string) wp_date(get_option('date_format') ?: 'F j, Y', $time, new DateTimeZone('UTC'));
    }

    /**
     * Warning for a project close to a limit, or at one before copying paused
     *
     * @since 2.0.3
     * @param array|null $usage Usage object.
     * @return string Empty while no limit is near.
     */
    private static function limit_warning($usage) {
        $stored = self::get_image_counts($usage);
        if (null === $stored['used']) {
            return '';
        }
        if (!ImgPro_CDN_Sync::has_room($usage)) {
            return self::pause_message(ImgPro_CDN_Settings::PAUSE_QUOTA, $usage, true);
        }

        $keep = self::room_near_limit($stored);
        // With the Uploads add-on on and a spending limit, the month goes on past its number
        $extras = !empty($usage['month']['new_images']['add_on']) && !empty($usage['month']['spending_limit_cents']);
        $add    = $extras ? null : self::room_near_limit(self::get_month_counts($usage));

        // Close to both limits, the one that comes first
        if (null !== $add && (null === $keep || $add < $keep)) {
            /* translators: 1: Number of images, 2: Date. */
            return sprintf(_n('Your project can add %1$s more new image this month. After that, new images keep loading from their original address until %2$s.', 'Your project can add %1$s more new images this month. After that, new images keep loading from their original address until %2$s.', $add, 'bandwidth-saver'), number_format_i18n($add), self::month_reset_date($usage));
        }
        if (null !== $keep) {
            /* translators: %s: Number of images. */
            return sprintf(_n('Your project has room for %s more image. When it reaches its limit, new images keep loading from their original address.', 'Your project has room for %s more images. When it reaches its limit, new images keep loading from their original address.', $keep, 'bandwidth-saver'), number_format_i18n($keep));
        }
        return '';
    }

    /**
     * How many more images a limit allows, once 90% of it is used
     *
     * @since 2.0.3
     * @param array{used: int|null, limit: int|null} $counts Counts.
     * @return int|null Null while the limit is far, or there is none.
     */
    private static function room_near_limit($counts) {
        $room = (int) $counts['limit'] - (int) $counts['used'];
        return $counts['limit'] && $room > 0 && $counts['used'] >= 0.9 * $counts['limit'] ? $room : null;
    }

    /**
     * Why copying is paused, reading the project's usage only when it matters
     *
     * Only the quota messages name the plan and its limits, so other pauses
     * cost no request to img.pro (for a rejected key it would fail anyway).
     *
     * @since 2.0.0
     * @param string              $reason   PAUSE_* constant.
     * @param ImgPro_CDN_Settings $settings Settings instance.
     * @param bool                $short    See pause_message().
     * @return string
     */
    public static function pause_text($reason, $settings, $short = false) {
        $usage = ImgPro_CDN_Settings::PAUSE_QUOTA === $reason ? self::get_usage($settings) : null;
        return self::pause_message($reason, $usage, $short);
    }

    /**
     * Sentence describing what the worker is doing
     *
     * @since 2.0.0
     * @param array $status Sync status.
     * @return string
     */
    public static function status_text($status) {
        switch ($status['phase']) {
            case 'scanning':
                return __('Scanning your Media Library…', 'bandwidth-saver');
            case 'matching':
                return __('Checking which files are already in your project…', 'bandwidth-saver');
            case 'uploading':
                /* translators: %s: Number of files. */
                return sprintf(_n('Copying %s file to img.pro…', 'Copying %s files to img.pro…', (int) $status['pending'], 'bandwidth-saver'), number_format_i18n((int) $status['pending']));
            case 'waiting':
                if ('database' === ($status['wait_reason'] ?? '')) {
                    return __('This site\'s database returned an error, so copying waits a little before trying again.', 'bandwidth-saver');
                }
                return empty($status['removing'])
                    ? __('img.pro is busy or did not answer, so copying waits a little before trying again.', 'bandwidth-saver')
                    : __('img.pro is busy or did not answer, so deleting waits a little before trying again.', 'bandwidth-saver');
            case 'paused':
                if (ImgPro_CDN_Settings::PAUSE_QUOTA === $status['pause_reason']) {
                    // Not a problem to solve: a new month ends it too
                    return __('Copying is paused.', 'bandwidth-saver');
                }
                return empty($status['removing'])
                    ? __('Nothing is copied until the problem described above is solved.', 'bandwidth-saver')
                    : __('Nothing is deleted until the problem described above is solved.', 'bandwidth-saver');
            case 'removing':
                return __('Deleting this site\'s images from img.pro…', 'bandwidth-saver');
        }
        if (!empty($status['waiting'])) {
            return __('Some sizes wait for img.pro to make them. Nothing else is waiting to be copied.', 'bandwidth-saver');
        }
        return __('Nothing is waiting to be copied.', 'bandwidth-saver');
    }

    /**
     * "1,234 files" style count
     *
     * @since 2.0.0
     * @param int $count Files.
     * @return string
     */
    public static function count_text($count) {
        /* translators: %s: Number of files. */
        return sprintf(_n('%s file', '%s files', (int) $count, 'bandwidth-saver'), number_format_i18n((int) $count));
    }

    /**
     * Status texts for the settings page script
     *
     * Formatted here, so plurals follow the site's language.
     *
     * @since 2.0.0
     * @param array $status Sync status.
     * @return array{text: string, counts: string[]}
     */
    public static function status_labels($status) {
        $counts = [];
        foreach (['synced', 'remote', 'pending', 'waiting', 'idle', 'failed', 'skipped', 'deleting'] as $key) {
            $counts[$key] = self::count_text((int) $status[$key]);
        }
        return ['text' => self::status_text($status), 'counts' => $counts];
    }

    /**
     * Render the settings page
     *
     * @since 0.1.0
     * @return void
     */
    public function render_settings_page() {
        if (!ImgPro_CDN_Security::current_user_can()) {
            wp_die(esc_html__('You do not have permission to access this page.', 'bandwidth-saver'));
        }

        // Visiting the page is enough to retire the upgrade notice
        delete_option(ImgPro_CDN_Core::UPGRADE_NOTICE_OPTION);

        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Bandwidth Saver', 'bandwidth-saver'); ?></h1>
            <hr class="wp-header-end">
            <?php
            if ($this->settings->is_connected()) {
                $this->render_connected();
            } else {
                $this->render_leftover_notice();
                $this->render_connect_form();
            }
            ?>
        </div>
        <?php
    }

    /**
     * Form asking for an img.pro API key
     *
     * @since 2.0.0
     * @param bool $reconnect Whether a key is already stored (replacing it).
     * @return void
     */
    private function render_connect_form($reconnect = false) {
        $key_step = __('In a new project, choose Create a key. In any other, open API keys and choose New key, with Read and Write ticked. img.pro shows the key once, so copy it.', 'bandwidth-saver');
        ?>
        <h2 class="title"><?php echo $reconnect ? esc_html__('Replace your API key', 'bandwidth-saver') : esc_html__('Connect img.pro', 'bandwidth-saver'); ?></h2>
        <?php if ($reconnect) : ?>
            <p><?php echo esc_html($key_step); ?></p>
        <?php else : ?>
            <p><?php esc_html_e('Bandwidth Saver serves the images on your pages from your own img.pro project. It copies each image to your project the first time a page shows it, and your original files stay on your server.', 'bandwidth-saver'); ?></p>
            <ol>
                <li>
                    <?php
                    printf(
                        /* translators: %s: Link to the img.pro dashboard. */
                        esc_html__('Sign in at %s and open a project. A new account opens on its first one, and New project makes another. A project\'s first 100 images are free.', 'bandwidth-saver'),
                        '<a href="' . esc_url(ImgPro_CDN_Settings::DASHBOARD_URL) . '">img.pro</a>'
                    );
                    ?>
                </li>
                <li><?php echo esc_html($key_step); ?></li>
                <li><?php esc_html_e('Paste the key below.', 'bandwidth-saver'); ?></li>
            </ol>
        <?php endif; ?>
        <form id="imgpro-connect-form" autocomplete="off">
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="imgpro-api-key"><?php esc_html_e('API key', 'bandwidth-saver'); ?></label></th>
                    <td>
                        <input type="password" id="imgpro-api-key" class="regular-text code" placeholder="img_sk_live_…" spellcheck="false" autocomplete="off" aria-describedby="imgpro-api-key-description" required>
                        <p class="description" id="imgpro-api-key-description"><?php esc_html_e('On a paid plan, a JPEG or WebP photo is one image in your project, and img.pro makes its smaller sizes. On Free, each size a page shows is one image.', 'bandwidth-saver'); ?> <a href="<?php echo esc_url(ImgPro_CDN_Settings::PRICING_URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('See img.pro\'s plans', 'bandwidth-saver'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'bandwidth-saver'); ?></span></a></p>
                        <div id="imgpro-connect-error" class="notice notice-error inline hidden"><p></p></div>
                    </td>
                </tr>
            </table>
            <p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e('Connect', 'bandwidth-saver'); ?></button></p>
        </form>
        <?php
    }

    /**
     * Sync status for this page load
     *
     * Read once: the page's script and its markup show the same moment, and
     * the counts walk the whole file map.
     *
     * @since 2.0.0
     * @return array See ImgPro_CDN_Sync::get_status().
     */
    private function page_status() {
        if (null === $this->page_status) {
            $this->page_status = $this->sync->get_status();
        }
        return $this->page_status;
    }

    /**
     * Page body once a key is connected
     *
     * @since 2.0.0
     * @return void
     */
    private function render_connected() {
        $status   = $this->page_status();
        $removing = (bool) $this->settings->get('removing');
        $usage    = self::get_usage($this->settings);

        $this->render_pause_notice($status, $usage);
        $this->render_address_notice();
        $this->render_other_app_notice();

        if ($removing) {
            ?>
            <h2 class="title"><?php esc_html_e('Deleting images from img.pro', 'bandwidth-saver'); ?></h2>
            <?php $this->render_status_line($status, null); ?>
            <?php
        } else {
            $this->render_serving_form();
            $this->render_copying($status, $usage);
        }

        $this->render_usage($usage, $status, $removing);

        if (in_array($status['pause_reason'], [ImgPro_CDN_Settings::PAUSE_AUTH, ImgPro_CDN_Settings::PAUSE_DELETING], true)) {
            $this->render_connect_form(true);
        }
        ?>
        <h2 class="title"><?php esc_html_e('Disconnect', 'bandwidth-saver'); ?></h2>
        <?php if ($removing) : ?>
            <p><?php esc_html_e('Disconnecting now stops deleting and forgets your API key. Images not deleted yet stay in your img.pro project.', 'bandwidth-saver'); ?></p>
        <?php else : ?>
            <p><?php esc_html_e('Disconnecting stops serving images from img.pro and forgets your API key. Choose whether to keep this site\'s copies in your img.pro project or delete them.', 'bandwidth-saver'); ?></p>
        <?php endif; ?>
        <p>
            <button type="button" class="button" id="imgpro-disconnect"><?php esc_html_e('Disconnect and keep images', 'bandwidth-saver'); ?></button>
            <?php if (!$removing) : ?>
                <button type="button" class="button-link button-link-delete" id="imgpro-remove-all"><?php esc_html_e('Delete images from img.pro and disconnect', 'bandwidth-saver'); ?></button>
            <?php endif; ?>
        </p>
        <?php
    }

    /**
     * Serving on or off, saved with Save Changes
     *
     * @since 2.0.0
     * @return void
     */
    private function render_serving_form() {
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="<?php echo esc_attr(self::SAVE_ACTION); ?>">
            <?php wp_nonce_field(self::SAVE_ACTION); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Serve images', 'bandwidth-saver'); ?></th>
                    <td>
                        <fieldset>
                            <legend class="screen-reader-text"><span><?php esc_html_e('Serve images', 'bandwidth-saver'); ?></span></legend>
                            <label for="imgpro-enabled">
                                <input name="enabled" type="checkbox" id="imgpro-enabled" value="1" <?php checked((bool) $this->settings->get('enabled')); ?>>
                                <?php esc_html_e('Load images on your pages from img.pro', 'bandwidth-saver'); ?>
                            </label>
                            <p class="description"><?php esc_html_e('When a page shows an image for the first time, Bandwidth Saver copies it to your img.pro project, and the page loads it from img.pro once the copy is ready. While this is off, every image loads from its original address and pages ask for no new copies. Copy to img.pro in the Media Library works either way.', 'bandwidth-saver'); ?></p>
                        </fieldset>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Images from other websites', 'bandwidth-saver'); ?></th>
                    <td>
                        <fieldset>
                            <legend class="screen-reader-text"><span><?php esc_html_e('Images from other websites', 'bandwidth-saver'); ?></span></legend>
                            <label for="imgpro-remote">
                                <input name="remote" type="checkbox" id="imgpro-remote" value="1" <?php checked((bool) $this->settings->get('remote')); ?>>
                                <?php esc_html_e('Copy images that pages load from other websites', 'bandwidth-saver'); ?>
                            </label>
                            <p class="description"><?php esc_html_e('Posts can show images from other addresses, such as an earlier domain of this site or an image inserted from a URL. img.pro copies such an image from its address the first time a page shows it, and each one counts as an image in your project. Copy only images you have the right to use.', 'bandwidth-saver'); ?></p>
                        </fieldset>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <?php
    }

    /**
     * What is copied, what waits, and what failed
     *
     * @since 2.0.0
     * @param array      $status Sync status.
     * @param array|null $usage  Usage object.
     * @return void
     */
    private function render_copying($status, $usage) {
        $rows = [
            'synced'   => [__('Copied', 'bandwidth-saver'), __('Sizes img.pro made from a photo\'s copy are counted here too.', 'bandwidth-saver')],
            'remote'   => [__('From other websites', 'bandwidth-saver'), __('Copies of images pages load from other websites, included in Copied.', 'bandwidth-saver')],
            'pending'  => [__('Queued', 'bandwidth-saver'), __('Pages showed these files, or someone copied them from the Media Library. They keep loading from their original address until their copies are ready.', 'bandwidth-saver')],
            'waiting'  => [__('Waiting for img.pro', 'bandwidth-saver'), __('Sizes img.pro makes later: once your project has transformations again, once this site\'s server can reach them, or once a photo hidden in your project is shown again. They load from your server until then.', 'bandwidth-saver')],
            // Pages ask for copies only while they are served from img.pro
            'idle'     => [__('Not copied yet', 'bandwidth-saver'), $this->settings->is_serving() ? __('Copied when a page shows them.', 'bandwidth-saver') : ''],
            'failed'   => [__('Copy failed', 'bandwidth-saver'), ''],
            'skipped'  => [__('Stays on your server', 'bandwidth-saver'), __('img.pro does not accept these images: formats other than JPEG, PNG, GIF, WebP, AVIF and HEIC, files larger than 20 MB, and animated PNGs. Images missing from the uploads folder, and images img.pro blocked, are counted here too.', 'bandwidth-saver')],
            'deleting' => [__('Being deleted from img.pro', 'bandwidth-saver'), __('Copies of files deleted in WordPress.', 'bandwidth-saver')],
        ];
        ?>
        <h2 class="title"><?php esc_html_e('Copying to img.pro', 'bandwidth-saver'); ?></h2>
        <p><?php esc_html_e('Bandwidth Saver copies an image to your img.pro project the first time a page shows it. Images no page shows are not copied, and use none of your project\'s images, until you copy them.', 'bandwidth-saver'); ?></p>
        <?php $this->render_status_line($status, $usage); ?>
        <?php $unreachable = self::unreachable_message($status, $usage); ?>
        <div class="notice notice-warning inline<?php echo '' === $unreachable ? ' hidden' : ''; ?>" id="imgpro-unreachable-notice">
            <p id="imgpro-unreachable-message"><?php echo esc_html($unreachable); ?></p>
        </div>
        <table class="form-table imgpro-counts" role="presentation">
            <?php foreach ($rows as $key => list($label, $description)) : ?>
                <tr id="imgpro-row-<?php echo esc_attr($key); ?>"<?php echo (in_array($key, ['deleting', 'remote', 'waiting'], true) && !$status[$key]) ? ' class="hidden"' : ''; ?>>
                    <th scope="row"><?php echo esc_html($label); ?></th>
                    <td>
                        <?php /* In a paragraph, as in core's tables, so it lines up with its label */ ?>
                        <p><span id="imgpro-count-<?php echo esc_attr($key); ?>"><?php echo esc_html(self::count_text((int) $status[$key])); ?></span></p>
                        <?php if ('failed' === $key) : ?>
                            <?php /* Its own paragraph: a button beside the count would push the count below its label */ ?>
                            <p><button type="button" class="button<?php echo $status['failed'] ? '' : ' hidden'; ?>" id="imgpro-retry"><?php esc_html_e('Retry failed files', 'bandwidth-saver'); ?></button></p>
                            <?php $this->render_failures(); ?>
                        <?php elseif ('skipped' === $key) : ?>
                            <?php $this->render_skipped(); ?>
                        <?php endif; ?>
                        <?php if ('' !== $description) : ?>
                            <p class="description"><?php echo esc_html($description); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p><?php echo esc_html(self::sizes_text($usage)); ?></p>
        <p>
            <?php
            printf(
                /* translators: 1: Link to the Media Library, 2: Link to its list view. */
                esc_html__('To copy an image before a page shows it, open it in the %1$s and choose Copy to img.pro. To copy several, switch to %2$s, select them, and choose Copy to img.pro from Bulk actions.', 'bandwidth-saver'),
                '<a href="' . esc_url(admin_url('upload.php')) . '">' . esc_html__('Media Library', 'bandwidth-saver') . '</a>',
                '<a href="' . esc_url(admin_url('upload.php?mode=list')) . '">' . esc_html__('list view', 'bandwidth-saver') . '</a>'
            );
            ?>
        </p>
        <?php
    }

    /**
     * Sentence describing the worker, with Try again now when it applies
     *
     * @since 2.0.0
     * @param array      $status Sync status.
     * @param array|null $usage  Usage object, or null when it is not known.
     * @return void
     */
    private function render_status_line($status, $usage) {
        ?>
        <p>
            <span id="imgpro-status-text"><?php echo esc_html(self::status_text($status)); ?></span>
            <button type="button" class="button<?php echo self::can_resume($status, $usage) ? '' : ' hidden'; ?>" id="imgpro-resume"><?php esc_html_e('Try again now', 'bandwidth-saver'); ?></button>
        </p>
        <?php
    }

    /**
     * Whether Try again now applies to a sync status
     *
     * Quota, paused-project and blocked-project pauses resume once the problem is
     * fixed on img.pro. A key problem, or a project being deleted, needs a new
     * key instead. A wait after repeated errors can grow to an hour, so it
     * can be cut short too, and so can the wait of sizes img.pro makes later,
     * unless the month's transformations are used up: the notice about those
     * says what helps.
     *
     * @since 2.0.0
     * @param array      $status Sync status.
     * @param array|null $usage  Usage object, or null when it is not known.
     * @return bool
     */
    public static function can_resume($status, $usage) {
        $needs_key = [ImgPro_CDN_Settings::PAUSE_AUTH, ImgPro_CDN_Settings::PAUSE_DELETING];
        return ('paused' === $status['phase'] && !in_array($status['pause_reason'], $needs_key, true))
            || 'waiting' === $status['phase']
            || ('ready' === $status['phase'] && $status['waiting'] > 0
                && ImgPro_CDN_Sync::SIZES_USED !== ImgPro_CDN_Sync::sizes_state($usage));
    }

    /**
     * What to do when this site's server cannot reach img.pro
     *
     * Uploads go to api.img.pro, so a server that only allows that address
     * copies images and still cannot check their sizes. An outage of img.pro
     * looks the same at first, so it is told after an hour of failures.
     *
     * @since 2.1.0
     * @param array      $status Sync status.
     * @param array|null $usage  Usage object, or null when it is not known.
     * @return string Empty when there is nothing to say.
     */
    public static function unreachable_message($status, $usage) {
        if ($status['removing']) {
            return '';
        }
        if ((new WP_Http())->block_request(ImgPro_CDN_API::get_base_url())) {
            return __('This site\'s settings do not let WordPress connect to img.pro, so nothing can be copied. Add api.img.pro and src.img.pro to WP_ACCESSIBLE_HOSTS in wp-config.php.', 'bandwidth-saver');
        }
        if (is_array($usage) && ImgPro_CDN_Sync::SIZES_NONE === ImgPro_CDN_Sync::sizes_state($usage)) {
            return '';
        }
        if (ImgPro_CDN_Sync::sizes_blocked()) {
            return __('This site\'s settings do not let WordPress connect to src.img.pro, where img.pro serves images, so every size is copied as an image of its own. To have img.pro make the sizes, add src.img.pro to WP_ACCESSIBLE_HOSTS in wp-config.php.', 'bandwidth-saver');
        }
        // Between the first failure and the last one, not until now: after a
        // day nothing is tried until a page shows a new photo
        if ($status['sizes_failing_since'] && $status['sizes_failed_at'] - $status['sizes_failing_since'] >= HOUR_IN_SECONDS) {
            return sprintf(
                /* translators: %s: Length of time, such as "3 hours". */
                __('When it last tried, %s ago, this site\'s server could not load images from src.img.pro, which it does to check the sizes img.pro makes. If your host only allows connections to some addresses, ask it to allow src.img.pro. After a day of this, every size is copied as an image of its own.', 'bandwidth-saver'),
                human_time_diff($status['sizes_failed_at'])
            );
        }
        return '';
    }

    /**
     * Notice explaining why copying is paused
     *
     * @since 2.0.0
     * @param array      $status Sync status.
     * @param array|null $usage  Usage object.
     * @return void
     */
    private function render_pause_notice($status, $usage) {
        $message = self::pause_message($status['pause_reason'], $usage);
        if ('' === $message) {
            return;
        }
        $at_limit = ImgPro_CDN_Settings::PAUSE_QUOTA === $status['pause_reason'] && !ImgPro_CDN_Sync::has_room($usage);
        // The blocked message is img.pro's own, the message for a limit says
        // all that img.pro's does once the usage tells which limit it is,
        // and a reason the plugin words itself (img.pro sent no words) is not
        // img.pro's; repeating any of them adds nothing
        $detail      = (string) $status['pause_detail'];
        $repeated    = ImgPro_CDN_Settings::PAUSE_BLOCKED === $status['pause_reason'] || ($at_limit && is_array($usage));
        $show_detail = '' !== $detail && !$repeated && 0 !== strpos($detail, ImgPro_CDN_Files::REASON_PREFIX);
        ?>
        <div class="notice notice-warning" id="imgpro-pause-notice">
            <p><?php echo esc_html($message); ?></p>
            <?php if ($at_limit) : ?>
                <p><a href="<?php echo esc_url(ImgPro_CDN_Settings::BILLING_URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Open Billing on img.pro', 'bandwidth-saver'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'bandwidth-saver'); ?></span></a></p>
            <?php endif; ?>
            <?php if ($show_detail) : ?>
                <p>
                    <?php
                    /* translators: %s: Error message returned by img.pro. */
                    printf(esc_html__('img.pro said: %s', 'bandwidth-saver'), esc_html($status['pause_detail']));
                    ?>
                </p>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Notice shown when the site's address no longer matches its label
     *
     * The label stored at connection keeps identifying the site's images
     * after a move. A copy of the site (a staging site, say) inherits the
     * same key, label and file map, so deleting media there would delete
     * the original site's images.
     *
     * @since 2.0.0
     * @return void
     */
    private function render_address_notice() {
        $label   = ImgPro_CDN_Settings::get_site_label();
        $current = ImgPro_CDN_Settings::current_site_label();
        if ($label === $current) {
            return;
        }
        ?>
        <div class="notice notice-warning">
            <p>
                <?php
                /* translators: 1: Address the site connected from, 2: The site's current address. */
                printf(esc_html__('This site connected to img.pro as %1$s, but its address is now %2$s.', 'bandwidth-saver'), '<strong>' . esc_html($label) . '</strong>', '<strong>' . esc_html($current) . '</strong>');
                ?>
            </p>
            <p><?php esc_html_e('If you moved the site, there is nothing to do: its images on img.pro keep the old address as their label.', 'bandwidth-saver'); ?></p>
            <p>
                <?php
                printf(
                    /* translators: %s: Label of the Disconnect and keep images button. */
                    esc_html__('If this is a copy of another site, such as a staging site, click %s below. While connected, deleting media here also deletes the original site\'s images from img.pro. Connecting again afterwards gives this copy its own label and its own copies.', 'bandwidth-saver'),
                    esc_html__('Disconnect and keep images', 'bandwidth-saver')
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * Notice, shown once, about copies left in a project this site no longer uses
     *
     * Deletions queued under an earlier key name copies in that project's
     * storage, which the current key cannot delete.
     *
     * @since 2.0.0
     * @return void
     */
    private function render_other_app_notice() {
        $count = (int) get_option(ImgPro_CDN_Sync::OTHER_APP_OPTION, 0);
        if ($count < 1) {
            return;
        }
        delete_option(ImgPro_CDN_Sync::OTHER_APP_OPTION);
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <?php
                printf(
                    /* translators: %s: Number of images. */
                    esc_html(_n('%s image this site no longer uses is still in the img.pro project it used before, because this site now uses another project. You can delete it in that project on img.pro.', '%s images this site no longer uses are still in the img.pro project it used before, because this site now uses another project. You can delete them in that project on img.pro.', $count, 'bandwidth-saver')),
                    esc_html(number_format_i18n($count))
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * Notice shown after "delete images" finished with some images left
     *
     * @since 2.0.0
     * @return void
     */
    private function render_leftover_notice() {
        $leftover = (int) get_option(ImgPro_CDN_Sync::LEFTOVER_OPTION, 0);
        if ($leftover < 1) {
            return;
        }
        ?>
        <div class="notice notice-warning">
            <p>
                <?php
                printf(
                    /* translators: %s: Number of images. */
                    esc_html(_n('%s image could not be deleted from img.pro. You can delete it in your img.pro project.', '%s images could not be deleted from img.pro. You can delete them in your img.pro project.', $leftover, 'bandwidth-saver')),
                    esc_html(number_format_i18n($leftover))
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * Most recent upload failures
     *
     * @since 2.0.0
     * @return void
     */
    private function render_failures() {
        self::render_file_list(ImgPro_CDN_Files::get_recent_failures(5), __('Recent failures', 'bandwidth-saver'));
    }

    /**
     * Files most recently found to stay on the server, with why
     *
     * @since 2.0.0
     * @return void
     */
    private function render_skipped() {
        self::render_file_list(ImgPro_CDN_Files::get_recent_skipped(5), __('Files that stay on your server', 'bandwidth-saver'));
    }

    /**
     * A collapsed list of files and their reasons
     *
     * @since 2.0.0
     * @param object[] $rows    Rows with file and error.
     * @param string   $summary The list's title.
     * @return void
     */
    private static function render_file_list($rows, $summary) {
        if (empty($rows)) {
            return;
        }
        ?>
        <details class="imgpro-failures">
            <summary><?php echo esc_html($summary); ?></summary>
            <ul class="ul-disc">
                <?php foreach ($rows as $row) : ?>
                    <li><code><?php echo esc_html($row->file); ?></code> <?php echo esc_html(ImgPro_CDN_Files::error_text($row->error)); ?></li>
                <?php endforeach; ?>
            </ul>
        </details>
        <?php
    }

    /**
     * Plan, image counts and transformations of the connected project
     *
     * @since 2.0.0
     * @param array|null $usage    Usage object.
     * @param array      $status   Sync status.
     * @param bool       $removing Whether the site's images are being deleted.
     * @return void
     */
    private function render_usage($usage, $status, $removing) {
        $new_images = self::format_month_counts($usage);
        $transforms = self::format_transform_counts($usage);
        $message    = $removing ? '' : self::transform_message($usage);
        ?>
        <h2 class="title"><?php esc_html_e('Your img.pro project', 'bandwidth-saver'); ?></h2>
        <table class="form-table imgpro-counts" role="presentation">
            <?php if (!empty($usage['plan'])) : ?>
                <tr>
                    <th scope="row"><?php esc_html_e('Plan', 'bandwidth-saver'); ?></th>
                    <?php /* A plan this version does not know yet is a paid one; never print the raw key */ ?>
                    <td><p><?php echo esc_html(self::get_plan_name($usage) ?: __('Paid plan', 'bandwidth-saver')); ?></p></td>
                </tr>
            <?php endif; ?>
            <tr>
                <th scope="row"><?php esc_html_e('Images stored', 'bandwidth-saver'); ?></th>
                <td>
                    <p id="imgpro-usage-images"><?php echo esc_html(self::format_image_counts($usage)); ?></p>
                    <p class="description"><?php esc_html_e('Every site connected to this project counts toward this total.', 'bandwidth-saver'); ?></p>
                </td>
            </tr>
            <tr id="imgpro-row-new-images"<?php echo null === $new_images ? ' class="hidden"' : ''; ?>>
                <th scope="row"><?php esc_html_e('New images this month', 'bandwidth-saver'); ?></th>
                <td>
                    <p id="imgpro-usage-new-images"><?php echo esc_html((string) $new_images); ?></p>
                    <p class="description"><?php esc_html_e('Deleted images count too, and the number starts again on the 1st of each month.', 'bandwidth-saver'); ?></p>
                </td>
            </tr>
            <tr id="imgpro-row-transforms"<?php echo null === $transforms ? ' class="hidden"' : ''; ?>>
                <th scope="row"><?php esc_html_e('Transformations this month', 'bandwidth-saver'); ?></th>
                <td>
                    <p id="imgpro-usage-transforms"><?php echo esc_html((string) $transforms); ?></p>
                    <p class="description"><?php esc_html_e('Sizes img.pro made of your photos. Each is made and counted once, however often it is viewed. The number starts again on the 1st of each month.', 'bandwidth-saver'); ?></p>
                    <div class="notice notice-warning inline<?php echo '' === $message ? ' hidden' : ''; ?>" id="imgpro-transforms-notice">
                        <p><span id="imgpro-transforms-message"><?php echo esc_html($message); ?></span> <a href="<?php echo esc_url(ImgPro_CDN_Settings::BILLING_URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Open Billing on img.pro', 'bandwidth-saver'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'bandwidth-saver'); ?></span></a></p>
                    </div>
                </td>
            </tr>
        </table>
        <?php
        // A quota pause has its own notice, and while every image is being
        // deleted the project's room does not matter
        $warning = !$removing && ImgPro_CDN_Settings::PAUSE_QUOTA !== $status['pause_reason'] ? self::limit_warning($usage) : '';
        if ('' !== $warning) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html($warning) . '</p></div>';
        }
        ?>
        <p><a href="<?php echo esc_url(ImgPro_CDN_Settings::DASHBOARD_URL); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Manage your project on img.pro', 'bandwidth-saver'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'bandwidth-saver'); ?></span></a></p>
        <?php
    }
}
