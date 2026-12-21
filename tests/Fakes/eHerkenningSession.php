<?php

declare(strict_types=1);

namespace OWC\IdpUserData;

/**
 * Fake eHerkenning session of the OpenID plugins, so a test can log a visitor in with a KVK and "vestigingsnummer".
 * Without a KVK the visitor is logged out, as when the plugins are not installed.
 */
class eHerkenningSession // phpcs:ignore PEAR.NamingConventions.ValidClassName.StartWithCapital -- Name of the class of the OpenID plugins.
{
	public static ?string $kvk = null;

	public static ?string $vestigingsnummer = null;

	public static function isLoggedIn(): bool
	{
		return null !== self::$kvk;
	}

	public static function getUserData(): ?object
	{
		if ( null === self::$kvk ) {
			return null;
		}

		return new class( self::$kvk, self::$vestigingsnummer ) {
			public function __construct( private string $kvk, private ?string $vestigingsnummer )
			{
			}

			public function getKvk(): string
			{
				return $this->kvk;
			}

			public function getVestigingsNummer(): ?string
			{
				return $this->vestigingsnummer;
			}
		};
	}
}
