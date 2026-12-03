<?php

namespace MediaWiki\Extension\DSALogin;

use Jumbojett\OpenIDConnectClient;
use MediaWiki\Session\Session;

class LinkClient extends OpenIDConnectClient {

	private Session $session;

	public function __construct( Session $session, string $providerUrl, string $clientId, string $clientSecret ) {
		parent::__construct( $providerUrl, $clientId, $clientSecret, $providerUrl );
		$this->session = $session;
	}

	public function redirect( string $url ) {
		throw new LinkRedirect( $url );
	}

	public function isExpectedState( string $state ): bool {
		$expected = $this->getSessionKey( 'openid_connect_state' );
		return is_string( $expected ) && $state !== '' && hash_equals( $expected, $state );
	}

	protected function startSession() {
	}

	protected function commitSession() {
		$this->session->save();
	}

	protected function getSessionKey( string $key ) {
		return $this->session->get( "dsalogin-link-$key", false );
	}

	protected function setSessionKey( string $key, $value ) {
		$this->session->set( "dsalogin-link-$key", $value );
	}

	protected function unsetSessionKey( string $key ) {
		$this->session->remove( "dsalogin-link-$key" );
	}
}
