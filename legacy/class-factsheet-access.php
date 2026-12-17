<?php
/**
 * Factsheet access and permissions.
 *
 * Centralizes checks for factsheet team membership (EAM) and restricted contributors.
 * Used by auth_post_meta filters and meta box display to restrict who can edit
 * certain fields (e.g. degree shortname, include in programs, taxonomies).
 *
 * @since 1.6.0
 */

class WSUWP_Factsheet_Access {

	/**
	 * Whether the user is a team member (EAM) for the given factsheet.
	 *
	 * Delegates to {@see \WSUWP\Plugin\Graduate\Factsheet_Team::is_team_member()}
	 * which also provides backward compatibility with legacy EAM post meta.
	 *
	 * @since 1.6.0
	 *
	 * @param int $user_id User ID.
	 * @param int $post_id Post ID (factsheet).
	 *
	 * @return bool
	 */
	public static function user_is_eam_user( $user_id, $post_id ) {
		return \WSUWP\Plugin\Graduate\Factsheet_Team::is_team_member( $user_id, $post_id );
	}

	/**
	 * Determines if a user is a restricted contributor.
	 *
	 * A user is locked when they do not have manage_options.
	 * Administrators and multisite super admins are not locked.
	 * Drafts are locked the same way as published factsheets.
	 *
	 * @since 1.6.0
	 * @since 1.3.0 Lock is manage_options only. The draft exception and role lists are gone.
	 *
	 * @param int      $user_id The user ID to check.
	 * @param int|null $post_id Unused. Kept so existing callers do not change.
	 *
	 * @return bool True when the user cannot edit administrator-only fields.
	 */
	public static function user_is_restricted_contributor( $user_id, $post_id = null ) {
		unset( $post_id );
		if ( user_can( $user_id, 'manage_options' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Auth filter: disallow restricted contributors from changing restricted meta.
	 *
	 * Restricted contributors include factsheet team members and users with
	 * contributor/author/editor roles.
	 *
	 * @since 1.6.0
	 *
	 * @param bool   $allowed   Whether the user is allowed to update the meta.
	 * @param string $meta_key  Meta key.
	 * @param int    $object_id Post ID.
	 * @param int    $user_id   User ID.
	 *
	 * @return bool
	 */
	public static function can_edit_restricted_field( $allowed, $meta_key, $object_id, $user_id ) {
		if ( self::user_is_restricted_contributor( $user_id, $object_id ) ) {
			return false;
		}

		return $allowed;
	}

	/**
	 * Team members may edit the Global Campus URL only when the saved campus is Yes.
	 *
	 * The saved value is checked, never the posted one.
	 *
	 * @param bool   $allowed   Whether the user may update the meta.
	 * @param string $meta_key  Meta key.
	 * @param int    $object_id Post ID.
	 * @param int    $user_id   User ID.
	 * @return bool
	 */
	public static function can_edit_global_campus_url( $allowed, $meta_key, $object_id, $user_id ) {
		unset( $meta_key );
		if ( user_can( $user_id, 'manage_options' ) ) {
			return $allowed;
		}
		$locations = get_post_meta( $object_id, 'gsdp_locations', true );
		if ( is_array( $locations ) && isset( $locations['Global Campus (online)'] ) && 'Yes' === $locations['Global Campus (online)'] ) {
			return $allowed;
		}
		return false;
	}
}