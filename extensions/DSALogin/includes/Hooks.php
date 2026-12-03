<?php

namespace MediaWiki\Extension\DSALogin;

use MediaWiki\Auth\AuthManager;
use MediaWiki\Context\RequestContext;
use MediaWiki\Output\Hook\BeforePageDisplayHook;
use MediaWiki\Preferences\Hook\GetPreferencesHook;
use MediaWiki\SpecialPage\Hook\AuthChangeFormFieldsHook;
use MediaWiki\SpecialPage\Hook\SpecialPage_initListHook;
use Wikimedia\Rdbms\IConnectionProvider;

class Hooks implements AuthChangeFormFieldsHook, BeforePageDisplayHook, GetPreferencesHook, SpecialPage_initListHook {

	public function __construct( private readonly IConnectionProvider $dbProvider ) {
	}

	public function onAuthChangeFormFields( $requests, $fieldInfo, &$formDescriptor, $action ) {
		if ( $action !== AuthManager::ACTION_LOGIN || !isset( $formDescriptor['pluggableauthlogin0'] ) ) {
			return;
		}

		if ( RequestContext::getMain()->getRequest()->getVal( 'force' ) === 'LinkDSAAccount' ) {
			unset( $formDescriptor['pluggableauthlogin0'] );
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

	public function onGetPreferences( $user, &$preferences ) {
		$linked = SpecialLinkDSAAccount::isLinked( $this->dbProvider, $user->getId() );
		$preferences['dsalogin-link'] = [
			'type' => 'info',
			'raw' => true,
			'label-message' => 'dsalogin-pref-label',
			'default' => wfMessage( $linked ? 'dsalogin-pref-linked' : 'dsalogin-pref-unlinked' )->parse(),
			'section' => 'personal/info',
		];
	}

	public function onSpecialPage_initList( &$list ) {
		unset( $list['ChangeEmail'] );
	}
}
