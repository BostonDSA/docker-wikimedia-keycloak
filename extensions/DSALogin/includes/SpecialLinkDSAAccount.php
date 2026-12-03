<?php

namespace MediaWiki\Extension\DSALogin;

use Jumbojett\OpenIDConnectClientException;
use MediaWiki\Config\Config;
use MediaWiki\Extension\OpenIDConnect\OpenIDConnectStore;
use MediaWiki\HTMLForm\HTMLForm;
use MediaWiki\Logger\LoggerFactory;
use MediaWiki\SpecialPage\SpecialPage;
use Wikimedia\Rdbms\IConnectionProvider;

class SpecialLinkDSAAccount extends SpecialPage {

	public function __construct(
		private readonly OpenIDConnectStore $store,
		private readonly IConnectionProvider $dbProvider,
		private readonly Config $config
	) {
		parent::__construct( 'LinkDSAAccount' );
	}

	public function doesWrites() {
		return true;
	}

	protected function getGroupName() {
		return 'login';
	}

	public function getLoginSecurityLevel() {
		return $this->getName();
	}

	public function execute( $subPage ) {
		$this->setHeaders();
		$this->requireNamedUser();
		if ( !$this->checkLoginSecurityLevel( $this->getLoginSecurityLevel() ) ) {
			return;
		}

		$out = $this->getOutput();
		$request = $this->getRequest();
		$provider = $this->getProviderConfig();
		if ( !$provider ) {
			$out->addWikiMsg( 'dsalogin-link-notconfigured' );
			return;
		}

		if ( self::isLinked( $this->dbProvider, $this->getUser()->getId() ) ) {
			$out->addWikiMsg( 'dsalogin-link-already' );
			return;
		}

		$isCallback = $request->getCheck( 'code' ) || $request->getCheck( 'error' );
		$isStart = $request->wasPosted()
			&& $this->getUser()->matchEditToken( $request->getVal( 'wpEditToken' ) );
		if ( !$isCallback && !$isStart ) {
			$this->showForm();
			return;
		}

		$client = new LinkClient(
			$request->getSession(),
			$provider['providerURL'],
			$provider['clientID'],
			$provider['clientsecret']
		);
		$client->setRedirectURL( $this->getPageTitle()->getFullURL() );
		$client->addScope( [ 'openid' ] );
		$client->setCodeChallengeMethod( 'S256' );
		$client->addAuthParam( [ 'prompt' => 'login' ] );

		try {
			if ( $isCallback && !$client->isExpectedState( $request->getVal( 'state', '' ) ) ) {
				throw new OpenIDConnectClientException( 'Unexpected state' );
			}
			if ( !$client->authenticate() ) {
				throw new OpenIDConnectClientException( 'Authentication did not complete' );
			}
		} catch ( LinkRedirect $redirect ) {
			$out->redirect( $redirect->url );
			return;
		} catch ( OpenIDConnectClientException $e ) {
			LoggerFactory::getInstance( 'DSALogin' )->warning( 'Linking failed: ' . $e->getMessage() );
			$out->addWikiMsg( 'dsalogin-link-failed' );
			$this->showForm();
			return;
		}

		$this->link( (string)$client->getVerifiedClaims( 'sub' ), $provider['providerURL'] );
	}

	private function getProviderConfig(): ?array {
		foreach ( $this->config->get( 'PluggableAuth_Config' ) as $entry ) {
			if ( ( $entry['plugin'] ?? null ) === 'OpenIDConnect' ) {
				return $entry['data'];
			}
		}
		return null;
	}

	public static function isLinked( IConnectionProvider $dbProvider, int $userId ): bool {
		return (bool)$dbProvider->getReplicaDatabase()->newSelectQueryBuilder()
			->select( 'oidc_user' )
			->from( 'openid_connect' )
			->where( [ 'oidc_user' => $userId ] )
			->caller( __METHOD__ )
			->fetchField();
	}

	private function showForm(): void {
		HTMLForm::factory( 'codex', [], $this->getContext() )
			->setPreHtml( $this->msg( 'dsalogin-link-intro' )->parseAsBlock() )
			->setSubmitTextMsg( 'dsalogin-link-button' )
			->prepareForm()
			->displayForm( false );
	}

	private function link( string $subject, string $issuer ): void {
		$user = $this->getUser();
		$out = $this->getOutput();
		[ $previousId, $previousName ] = $this->store->findUser( $subject, $issuer );

		$dbw = $this->dbProvider->getPrimaryDatabase();
		$dbw->startAtomic( __METHOD__ );
		if ( $previousId !== null ) {
			$dbw->newDeleteQueryBuilder()
				->deleteFrom( 'openid_connect' )
				->where( [ 'oidc_subject' => $subject, 'oidc_issuer' => $issuer ] )
				->caller( __METHOD__ )
				->execute();
		}
		$this->store->saveExtraAttributes( $user->getId(), $subject, $issuer );
		$dbw->endAtomic( __METHOD__ );
		LoggerFactory::getInstance( 'DSALogin' )->info( 'Linked DSA account to user {user} (moved from {previous})', [
			'user' => $user->getId(),
			'previous' => $previousId ?? 'none',
		] );

		$out->addWikiMsg( 'dsalogin-link-success', $user->getName() );
		if ( $previousId !== null ) {
			$out->addWikiMsg( 'dsalogin-link-moved', $previousName );
		}
	}
}
