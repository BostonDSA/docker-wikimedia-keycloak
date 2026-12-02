<?php

namespace MediaWiki\Extension\DSALogin;

use MediaWiki\Auth\AuthManager;
use MediaWiki\Output\Hook\BeforePageDisplayHook;
use MediaWiki\SpecialPage\Hook\AuthChangeFormFieldsHook;

class Hooks implements AuthChangeFormFieldsHook, BeforePageDisplayHook {

	public function onAuthChangeFormFields( $requests, $fieldInfo, &$formDescriptor, $action ) {
		if ( $action !== AuthManager::ACTION_LOGIN || !isset( $formDescriptor['pluggableauthlogin0'] ) ) {
			return;
		}

		// Reordered with CSS only: the first submit button in the DOM is what Enter triggers.
		$formDescriptor['pluggableauthlogin0']['cssclass'] = 'dsalogin-sso-button';
		$formDescriptor['pluggableauthlogin0']['flags'] = [ 'primary', 'progressive' ];
		if ( isset( $formDescriptor['loginattempt'] ) ) {
			$formDescriptor['loginattempt']['flags'] = [];
		}

		$formDescriptor['dsalogin-divider'] = [
			'type' => 'info',
			'default' => wfMessage( 'dsalogin-divider' )->text(),
			'cssclass' => 'dsalogin-divider',
			'weight' => 102,
		];
	}

	public function onBeforePageDisplay( $out, $skin ): void {
		if ( $out->getTitle()->isSpecial( 'Userlogin' ) ) {
			$out->addModuleStyles( 'ext.dsaLogin.styles' );
		}
	}
}
