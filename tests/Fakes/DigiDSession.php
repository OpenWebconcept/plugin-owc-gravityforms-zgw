<?php

declare(strict_types=1);

namespace OWC\IdpUserData;

/**
 * Fake DigiD session of the OpenID plugins, so a test can log a visitor in with a BSN.
 * Without a BSN the visitor is logged out, as when the plugins are not installed.
 */
class DigiDSession
{
	public static ?string $bsn = null;

	public static function isLoggedIn(): bool
	{
		return null !== self::$bsn;
	}

	public static function getUserData(): ?object
	{
		if ( null === self::$bsn ) {
			return null;
		}

		return new class( self::$bsn ) {
			public function __construct( private string $bsn )
			{
			}

			public function getBsn(): string
			{
				return $this->bsn;
			}
		};
	}
}
