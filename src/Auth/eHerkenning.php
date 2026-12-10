<?php

declare(strict_types=1);

/**
 * Retrieve the Chamber of Commerce number (KVK) by integrating with eHerkenning authentication.
 *
 * @package OWC_GravityForms_ZGW
 * @author  Yard | Digital Agency
 * @since   1.1.0
 */

namespace OWCGravityFormsZGW\Auth;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve the Chamber of Commerce number (KVK) by integrating with eHerkenning authentication.
 *
 * @since 1.1.0
 */
class eHerkenning
{
	public static function make(): self
	{
		return new static();
	}

	public function kvk(): string
	{
		if ( ! class_exists( '\OWC\IdpUserData\eHerkenningSession' ) ) {
			return '';
		}

		if ( ! \OWC\IdpUserData\eHerkenningSession::isLoggedIn() || is_null( \OWC\IdpUserData\eHerkenningSession::getUserData() ) ) {
			return '';
		}

		return \OWC\IdpUserData\eHerkenningSession::getUserData()->getKvk();
	}

	/**
	 * Not every identity provider supplies the "vestigingsnummer" (it is not part of
	 * the eHerkenningUserDataInterface), so an empty string is returned when it is missing.
	 *
	 * @since 1.20.0
	 */
	public function vestigingsnummer(): string
	{
		if ( ! class_exists( '\OWC\IdpUserData\eHerkenningSession' ) ) {
			return '';
		}

		if ( ! \OWC\IdpUserData\eHerkenningSession::isLoggedIn() ) {
			return '';
		}

		$user_data = \OWC\IdpUserData\eHerkenningSession::getUserData();

		if ( ! is_object( $user_data ) || ! method_exists( $user_data, 'getVestigingsNummer' ) ) {
			return '';
		}

		$vestigingsnummer = $user_data->getVestigingsNummer();

		return is_string( $vestigingsnummer ) ? $vestigingsnummer : '';
	}
}
