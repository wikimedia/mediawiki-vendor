<?php
namespace SmashPig\Maintenance;

require 'ExpiredPendingMessageScriptBase.php';

use SmashPig\Core\DataStores\PendingDatabase;

/**
 * Deletes old messages from the pending table
 */
class DeleteExpiredPendingMessages extends ExpiredPendingMessageScriptBase {

	protected function doTheThing( PendingDatabase $pendingDatabase, string $deleteBefore, ?string $gateway ): int {
		return $pendingDatabase->deleteOldMessages( $deleteBefore, $gateway );
	}
}

$maintClass = DeleteExpiredPendingMessages::class;

require RUN_MAINTENANCE_IF_MAIN;
