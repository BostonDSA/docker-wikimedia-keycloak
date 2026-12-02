<?php

namespace MediaWiki\Extension\DSALogin;

use Exception;

class LinkRedirect extends Exception {

	public function __construct( public readonly string $url ) {
		parent::__construct( 'Redirect to identity provider' );
	}
}
