<?php

use OWCGravityFormsZGW\Transactions\Controllers\RetryController;

beforeEach(
	function () {
		WP_Mock::setUp();
	}
);

afterEach(
	function () {
		WP_Mock::tearDown();
	}
);

function mock_retry_transaction( string $post_type, string $status, int $entry_id ): void
{
	WP_Mock::userFunction( 'get_post_type', array( 'return' => $post_type ) );
	WP_Mock::userFunction( 'get_post_status', array( 'return' => $status ) );
	WP_Mock::userFunction( 'get_post_meta', array( 'return' => (string) $entry_id ) );
}

it(
	'only allows retrying a failed transaction of the given entry',
	function ( string $post_type, string $status, int $transaction_entry_id, bool $expected ) {
		mock_retry_transaction( $post_type, $status, $transaction_entry_id );

		expect( ( new RetryControllerTestDouble() )->is_retryable( 10, 7 ) )->toBe( $expected );
	}
)->with(
	array(
		'failed'          => array( 'owc_zgw_transaction', 'transaction_failed', 7, true ),
		'successful'      => array( 'owc_zgw_transaction', 'transaction_success', 7, false ),
		'pending'         => array( 'owc_zgw_transaction', 'transaction_pending', 7, false ),
		'trashed'         => array( 'owc_zgw_transaction', 'trash', 7, false ),
		'other entry'     => array( 'owc_zgw_transaction', 'transaction_failed', 8, false ),
		'other post type' => array( 'post', 'transaction_failed', 7, false ),
	)
);

it(
	'does not allow retrying without a transaction',
	function () {
		expect( ( new RetryControllerTestDouble() )->is_retryable( 0, 7 ) )->toBeFalse();
	}
);

class RetryControllerTestDouble extends RetryController
{
	public function is_retryable( int $transaction_post_id, int $entry_id ): bool
	{
		return $this->is_retryable_transaction( $transaction_post_id, $entry_id );
	}
}
