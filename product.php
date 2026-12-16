<?php
/**
 * HIB Duplicate settings and behavior.
 *
 * @package HIB_Essentials
 */

namespace HIB\Essentials\HibDuplicate;

defined( 'ABSPATH' ) || exit;

/**
 * Only public editorial types are eligible, and custom types must be selected by
 * the administrator. Never rely on the admin picker for the permission check.
 */
function editorial_types(): array {
	$types = array();
	foreach ( get_post_types(
		array(
			'public'  => true,
			'show_ui' => true,
		),
		'objects'
	) as $key => $type ) {
		if ( $type->_builtin && ! in_array( $key, array( 'post', 'page' ), true ) ) {
			continue;
		}
		if ( preg_match( '/order|payment|refund|subscription|transaction|customer|invoice|coupon|product|booking|ticket|reserv|registr|member|user|account|private|personal|donation|profile|entry|submission|license|payout|receipt|enrollment|checkout|message|contact|passwor|credit|purchase|cart|log$|^(shop_|wc_|edd_)/i', $key ) ) {
			continue;
		}
		if ( post_type_supports( $key, 'title' ) && post_type_supports( $key, 'editor' ) && is_post_type_viewable( $type ) ) {
			$types[ $key ] = $type->labels->name;
		}
	}
	return $types;
}

/**
 * Describe settings, validation rules, and translated defaults.
 *
 * @return array Field definitions keyed by setting name.
 */
function fields(): array {
	$labels = __( 'Draft title', 'hib-duplicate' );
	$copy   = __( 'What to bring along', 'hib-duplicate' );
	return array(
		'post_types' => array(
			'type'    => 'post_types',
			'label'   => __( 'Editorial content', 'hib-duplicate' ),
			'options' => editorial_types(),
			'default' => array( 'post', 'page' ),
			'help'    => __( 'Choose only editorial types. Password-protected and private items are excluded.', 'hib-duplicate' ),
		),
		'open'       => array(
			'type'    => 'checkbox',
			'label'   => __( 'Open the new draft after Duplicate', 'hib-duplicate' ),
			'help'    => __( 'Bulk actions always return to the list.', 'hib-duplicate' ),
			'default' => false,
		),
		'prefix'     => array(
			'type'    => 'text',
			'label'   => __( 'Prefix', 'hib-duplicate' ),
			'default' => __( 'Copy of', 'hib-duplicate' ),
			'group'   => $labels,
		),
		'suffix'     => array(
			'type'    => 'text',
			'label'   => __( 'Suffix', 'hib-duplicate' ),
			'default' => '',
			'group'   => $labels,
		),
		'featured'   => array(
			'type'    => 'checkbox',
			'label'   => __( 'Use the same featured image', 'hib-duplicate' ),
			'default' => true,
			'group'   => $copy,
		),
		'terms'      => array(
			'type'    => 'checkbox',
			'label'   => __( 'Categories, tags and public taxonomies', 'hib-duplicate' ),
			'default' => true,
			'group'   => $copy,
		),
		'excerpt'    => array(
			'type'    => 'checkbox',
			'label'   => __( 'Excerpt', 'hib-duplicate' ),
			'default' => true,
			'group'   => $copy,
		),
		'template'   => array(
			'type'    => 'checkbox',
			'label'   => __( 'Page template', 'hib-duplicate' ),
			'default' => true,
			'group'   => $copy,
		),
		'meta'       => array(
			'type'    => 'text',
			'label'   => __( 'Public editorial fields', 'hib-duplicate' ),
			'help'    => __( 'Separate exact field names with commas, e.g. subtitle, byline. Only allow public text. Internal and sensitive keys are skipped.', 'hib-duplicate' ),
			'default' => '',
			'group'   => $copy,
		),
	);
}

/**
 * Restrict selected post types to eligible editorial content.
 *
 * @param array $s Normalized settings.
 *
 * @return array Normalized settings.
 */
function sanitize_settings( array $s ): array {
	$s['post_types'] = array_values( array_intersect( (array) $s['post_types'], array_keys( editorial_types() ) ) );
	return $s;
}

/**
 * Register the admin action and defer editor tools until admin initialization.
 */
function boot(): void {
	if ( ! is_admin() ) {
		return;
	}
	add_action( 'admin_init', __NAMESPACE__ . '\\register_tools' );
	add_action( 'admin_post_hib_duplicate', __NAMESPACE__ . '\\handle_single' );
}

/**
 * Add row, bulk, classic editor, and block editor actions for eligible content.
 */
function register_tools(): void {
	add_filter( 'page_row_actions', __NAMESPACE__ . '\\row_actions', 10, 2 );
	add_filter( 'post_row_actions', __NAMESPACE__ . '\\row_actions', 10, 2 );
	add_action( 'admin_notices', __NAMESPACE__ . '\\draft_notice' );
	add_action( 'post_submitbox_misc_actions', __NAMESPACE__ . '\\classic_button' );
	add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\block_button' );
	foreach ( settings()['post_types'] as $type ) {
		$object = get_post_type_object( $type );
		if ( ! $object || ! current_user_can( $object->cap->create_posts ) ) {
			continue;
		}
		add_filter( 'bulk_actions-edit-' . $type, __NAMESPACE__ . '\\bulk_actions' );
		add_filter( 'handle_bulk_actions-edit-' . $type, __NAMESPACE__ . '\\handle_bulk', 10, 3 );
	}
}

/**
 * Check content visibility, editorial type, and permissions for the current user.
 *
 * @param \WP_Post|null $post Candidate source post.
 *
 * @return bool Whether the source can be copied into a new draft.
 */
function eligible( $post ): bool {
	if ( ! $post instanceof \WP_Post || ! in_array( $post->post_type, settings()['post_types'], true )
		|| ! isset( editorial_types()[ $post->post_type ] ) || '' !== $post->post_password
		|| ! in_array( $post->post_status, array( 'publish', 'future', 'draft', 'pending' ), true ) ) {
		return false;
	}
	$caps = get_post_type_object( $post->post_type )->cap;
	return current_user_can( $caps->read_post, $post->ID )
		&& current_user_can( $caps->edit_post, $post->ID )
		&& current_user_can( $caps->create_posts );
}

/**
 * Join the configured prefix, original title, and suffix with spaces.
 *
 * @param string $title Original post title.
 * @param array  $s     Normalized settings.
 *
 * @return string Title for the new draft.
 */
function draft_title( string $title, array $s ): string {
	return trim( implode( ' ', array_filter( array( trim( $s['prefix'] ), $title, trim( $s['suffix'] ) ), 'strlen' ) ) );
}

/**
 * Copy eligible editorial content into a draft owned by the current user.
 *
 * @param int $id Source post ID.
 *
 * @return int New post ID, or zero when access is denied or insertion fails.
 */
function copy_draft( int $id ): int {
	$post = $id > 0 ? get_post( $id ) : null;
	if ( ! eligible( $post ) ) {
		return 0;
	}
	$s     = settings();
	$draft = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => $post->post_type,
				'post_status'  => 'draft',
				'post_author'  => get_current_user_id(),
				'post_title'   => draft_title( $post->post_title, $s ),
				'post_content' => $post->post_content,
				'post_excerpt' => $s['excerpt'] ? $post->post_excerpt : '',
			)
		),
		true
	);
	if ( is_wp_error( $draft ) || ! $draft ) {
		return 0;
	}

	// Reference existing media and terms, without creating attachments or new terms.
	if ( $s['featured'] ) {
		$image = get_post_thumbnail_id( $id );
		if ( $image && current_user_can( 'read_post', $image ) && wp_attachment_is_image( $image ) ) {
			set_post_thumbnail( $draft, $image );
		}
	}
	if ( $s['template'] ) {
		$template = get_page_template_slug( $post );
		if ( $template && ! validate_file( $template ) ) {
			update_post_meta( $draft, '_wp_page_template', $template );
		}
	}
	if ( $s['terms'] ) {
		foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
			if ( ! $tax->public || ! current_user_can( $tax->cap->assign_terms ) ) {
				continue;
			}
			$ids = wp_get_object_terms( $id, $tax->name, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $ids ) ) {
				wp_set_object_terms( $draft, array_map( 'intval', $ids ), $tax->name );
			}
		}
	}
	foreach ( array_unique( array_map( 'trim', explode( ',', $s['meta'] ) ) ) as $key ) {
		if ( ! preg_match( '/^[a-z][a-z0-9_-]{0,62}$/iD', $key )
			|| preg_match( '/(^|[-_])id($|[-_])|pass|key|token|secret|session|credit|card|user|customer|email|address|phone|nonce|lock|price|order|payment|invoice|license|auth|private|hash|uuid|guid|[_-]ids?$|^(wp|wc|edd)_/i', $key )
			|| is_protected_meta( $key, 'post' )
			|| ! current_user_can( 'edit_post_meta', $id, $key )
			|| ! current_user_can( 'add_post_meta', $draft, $key ) ) {
			continue;
		}
		foreach ( get_post_meta( $id, $key, false ) as $value ) {
			if ( is_string( $value ) && ! is_serialized( $value ) && wp_strip_all_tags( $value ) === $value ) {
				add_post_meta( $draft, $key, wp_slash( $value ) );
			}
		}
	}
	return $draft;
}

/**
 * Bind the requested action and source to a WordPress nonce.
 *
 * @param int    $id   Source post ID.
 * @param string $mode Copy or edit action key.
 *
 * @return string Form value containing the ID, mode, and nonce.
 */
function action_token( int $id, string $mode ): string {
	$key = $id . ':' . $mode;
	return $key . ':' . wp_create_nonce( 'hib_duplicate:' . $key );
}

/**
 * Target a separate footer form to avoid nesting forms in the editor.
 *
 * @param \WP_Post $post Source post.
 * @param string   $mode Copy or edit action key.
 *
 * @return string Submit button for the requested action.
 */
function action_button( \WP_Post $post, string $mode ): string {
	// Table rows and the classic editor already live inside another form.
	if ( ! has_action( 'admin_footer', __NAMESPACE__ . '\\action_form' ) ) {
		add_action( 'admin_footer', __NAMESPACE__ . '\\action_form' );
	}
	$label = 'edit' === $mode ? __( 'Duplicate & Edit', 'hib-duplicate' ) : __( 'Duplicate', 'hib-duplicate' );
	return sprintf(
		'<button type="submit" class="button-link" form="hib-duplicate-post" name="hib_copy" value="%s" aria-label="%s">%s</button>',
		esc_attr( action_token( $post->ID, $mode ) ),
		esc_attr( $label . ' — ' . wp_strip_all_tags( $post->post_title ) ),
		esc_html( $label )
	);
}

/**
 * Print the common form used by list and classic editor buttons.
 */
function action_form(): void {
	printf( '<form method="post" id="hib-duplicate-post" action="%s"><input type="hidden" name="action" value="hib_duplicate"></form>', esc_url( admin_url( 'admin-post.php' ) ) );
}

/**
 * Add duplication controls to authorized post and page rows.
 *
 * @param array    $actions Existing row actions.
 * @param \WP_Post $post    Post shown in the row.
 *
 * @return array Filtered list table actions.
 */
function row_actions( array $actions, \WP_Post $post ): array {
	if ( eligible( $post ) ) {
		$actions['hib_duplicate']      = action_button( $post, 'copy' );
		$actions['hib_duplicate_edit'] = action_button( $post, 'edit' );
	}
	return $actions;
}

/**
 * Offer duplication of the last saved version in the classic editor.
 *
 * @param \WP_Post|null $post Current editor post.
 */
function classic_button( $post ): void {
	if ( eligible( $post ) ) {
		$allowed = array( 'button' => array_fill_keys( array( 'type', 'class', 'form', 'name', 'value', 'aria-label' ), true ) );
		echo '<div class="misc-pub-section">' . wp_kses( action_button( $post, 'edit' ), $allowed ) . '<br><small>' . esc_html( __( 'Uses the last saved version.', 'hib-duplicate' ) ) . '</small></div>';
	}
}

/**
 * Load the block editor action and its nonce only for a saved eligible post.
 */
function block_button(): void {
	global $post;
	if ( ! eligible( $post ) || 'post' !== get_current_screen()->base ) {
		return;
	}
	wp_enqueue_script( SLUG . '-document', URL . 'document.js', array( 'wp-plugins', 'wp-element', 'wp-editor', 'wp-components' ), VERSION, true );
	wp_localize_script(
		SLUG . '-document',
		'hibDuplicateDocument',
		array(
			'endpoint' => admin_url( 'admin-post.php' ),
			'token'    => action_token( $post->ID, 'edit' ),
			'label'    => __( 'Duplicate & Edit', 'hib-duplicate' ),
			'help'     => __( 'Uses the last saved version.', 'hib-duplicate' ),
		)
	);
}

/**
 * Verify the request, create a draft, and return to the list or editor.
 */
function handle_single(): void {
	$token = isset( $_POST['hib_copy'] ) && is_string( $_POST['hib_copy'] ) ? sanitize_text_field( wp_unslash( $_POST['hib_copy'] ) ) : '';
	if ( ! preg_match( '/^([1-9][0-9]*):(copy|edit):([a-z0-9]+)$/iD', $token, $m )
		|| ! wp_verify_nonce( $m[3], 'hib_duplicate:' . $m[1] . ':' . $m[2] ) ) {
		wp_die( esc_html( __( 'Reload the list and try again.', 'hib-duplicate' ) ), '', array( 'response' => 403 ) );
	}
	$draft = copy_draft( (int) $m[1] );
	if ( ! $draft ) {
		wp_die( esc_html( __( 'This item cannot be duplicated.', 'hib-duplicate' ) ), '', array( 'response' => 403 ) );
	}
	$edit   = 'edit' === $m[2] || settings()['open'];
	$target = $edit ? get_edit_post_link( $draft, 'raw' ) : '';
	wp_safe_redirect( $target ? $target : result_url( admin_url( 'edit.php?post_type=' . get_post_type( $draft ) ), 1, 0 ) );
	exit;
}

/**
 * Add the draft action to the bulk menu.
 *
 * @param array $actions Existing list table actions.
 *
 * @return array Updated menu.
 */
function bulk_actions( array $actions ): array {
	$actions['hib_duplicate'] = __( 'Duplicate as drafts', 'hib-duplicate' );
	return $actions;
}

/**
 * Verify the bulk action and check each source separately.
 *
 * @param string $redirect Original list URL.
 * @param string $action   Selected action key.
 * @param array  $ids      Selected record IDs.
 *
 * @return string Redirect destination including success and skip counts.
 */
function handle_bulk( string $redirect, string $action, array $ids ): string {
	if ( 'hib_duplicate' !== $action ) {
		return $redirect;
	}
	check_admin_referer( 'bulk-posts' );
	$count = 0;
	$ids   = array_unique( array_map( 'absint', $ids ) );
	foreach ( $ids as $id ) {
		if ( $id && get_post_type( $id ) === get_current_screen()->post_type && copy_draft( $id ) ) {
			++$count;
		}
	}
	return result_url( $redirect, $count, count( $ids ) - $count );
}

/**
 * Attach signed outcome counts to a list URL.
 *
 * @param string $url     List URL.
 * @param int    $count   Drafts created.
 * @param int    $skipped Records skipped.
 *
 * @return string URL for the result notice.
 */
function result_url( string $url, int $count, int $skipped ): string {
	return add_query_arg(
		array(
			'hib_drafts'  => $count,
			'hib_skipped' => $skipped,
			'hib_result'  => wp_create_nonce( 'hib_copy_result:' . $count . ':' . $skipped ),
		),
		$url
	);
}

/**
 * Show the result only when the counts match the signed action.
 */
function draft_notice(): void {
	if ( ! isset( $_GET['hib_drafts'], $_GET['hib_skipped'], $_GET['hib_result'] ) || ! is_string( $_GET['hib_result'] ) ) {
		return;
	}
	$count   = absint( $_GET['hib_drafts'] );
	$skipped = absint( $_GET['hib_skipped'] );
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['hib_result'] ) ), 'hib_copy_result:' . $count . ':' . $skipped ) ) {
		return;
	}
	$message = 1 === $count ? __( 'One draft created.', 'hib-duplicate' )
		/* translators: %d is the number of new drafts. */
		: sprintf( __( '%d drafts created.', 'hib-duplicate' ), $count );
	if ( $skipped ) {
		/* translators: %d is the number of items skipped. */
		$message .= ' ' . sprintf( __( 'Skipped %d.', 'hib-duplicate' ), $skipped );
	}
	echo '<div class="notice notice-' . ( $skipped ? 'warning' : 'success' ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
}

/**
 * Show how a draft title will look without creating a post.
 *
 * @param array $s       Normalized settings.
 * @param bool  $preview Whether this is an editor or settings preview.
 *
 * @return string HTML for the current context.
 */
function render( array $s, bool $preview = false ): string {
	if ( ! $preview ) {
		return '';
	}
	$title = __( 'Autumn workshop', 'hib-duplicate' );
	return '<div class="hib-duplicate-preview"><p>' . esc_html( __( 'Original', 'hib-duplicate' ) ) . '<br><strong>' . esc_html( $title ) .
		'</strong></p><p>' . esc_html( __( 'New draft', 'hib-duplicate' ) ) . '<br><strong>' . esc_html( draft_title( $title, $s ) ) .
		'</strong></p><p>' . esc_html( __( 'Use the row actions in Posts or Pages to create a draft.', 'hib-duplicate' ) ) . '</p></div>';
}
