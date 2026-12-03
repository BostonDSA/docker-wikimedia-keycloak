<?php

namespace MediaWiki\Extension\DSALogin;

use MediaWiki\MediaWikiServices;
use MediaWiki\User\UserNameUtils;

class ClaimFilters {

	public static function email( $email, $attributes ): ?string {
		if ( ( $attributes['email_verified'] ?? false ) !== true || !is_string( $email ) || $email === '' ) {
			return null;
		}
		$services = MediaWikiServices::getInstance();
		[ $id ] = $services->getService( 'OpenIDConnectStore' )->getMigratedIdByEmail( $email );
		if ( $id !== null && SpecialLinkDSAAccount::isLinked( $services->getConnectionProvider(), (int)$id ) ) {
			return null;
		}
		return $email;
	}

	public static function username( $username, $attributes ): ?string {
		$candidates = [ (string)$username ];
		if ( str_contains( (string)$username, '@' ) ) {
			$candidates = [ trim( (string)( $attributes['name'] ?? '' ) ), strstr( (string)$username, '@', true ) ];
		}
		$utils = MediaWikiServices::getInstance()->getUserNameUtils();
		foreach ( $candidates as $candidate ) {
			$name = $utils->getCanonical( $candidate, UserNameUtils::RIGOR_CREATABLE );
			if ( $name !== false ) {
				return $name;
			}
		}
		return null;
	}
}
