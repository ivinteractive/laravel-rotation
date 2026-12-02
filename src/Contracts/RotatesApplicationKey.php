<?php

namespace IvInteractive\Rotation\Contracts;

use Illuminate\Bus\Batch;
use Illuminate\Bus\PendingBatch;
use Illuminate\Encryption\Encrypter;
use Symfony\Component\Console\Helper\ProgressBar;

interface RotatesApplicationKey
{
    /**
     * Set the identifier for the database column (table.id.column).
     */
    public function setColumnIdentifier(string $columnIdentifier): void;

    /**
     * Get chunked database records and push to the queue for re-encryption.
     */
    public function rotate(PendingBatch $batch, ?ProgressBar $bar = null): void;

    /**
     * Re-encrypt an individual database record.
     */
    public function rotateRecord(\stdClass $record): void;

    /**
     * Re-encrypt an encrypted value.
     *
     * @return string The value after encryption with the new key
     */
    public function reencrypt(string $encryptedValue): string;

    /**
     * Get the table for the currently-set column.
     *
     * @return string The table name
     */
    public function getTable(): string;

    /**
     * Get the primary key for the currently-set column.
     *
     * @return string The primary key column name
     */
    public function getPrimaryKey(): string;

    /**
     * Get the name for the currently-set column.
     *
     * @return string The column name
     */
    public function getColumn(): string;

    /**
     * Get the number of records for the currently-set column.
     *
     * @return int The count
     */
    public function getCount(): int;

    /**
     * Get the old Encrypter.
     */
    public function getOldEncrypter(): ?Encrypter;

    /**
     * Get the new Encrypter.
     */
    public function getNewEncrypter(): ?Encrypter;

    /**
     * The actions to run when the batch is complete.
     */
    public static function finish(Batch $batch): void;

    public function makeBatch(bool $withHorizon = false): PendingBatch;
}
