<?php

class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public function __construct(private PDO $database)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $statement = $this->database->prepare(
            'SELECT session_data FROM sesiones_web WHERE session_id = :session_id'
        );
        $statement->execute([':session_id' => $id]);
        $data = $statement->fetchColumn();

        return $data === false ? '' : (string) $data;
    }

    public function write(string $id, string $data): bool
    {
        $statement = $this->database->prepare(
            'INSERT INTO sesiones_web (session_id, session_data, last_activity)
             VALUES (:session_id, :session_data, :last_activity)
             ON DUPLICATE KEY UPDATE
                session_data = VALUES(session_data),
                last_activity = VALUES(last_activity)'
        );

        return $statement->execute([
            ':session_id' => $id,
            ':session_data' => $data,
            ':last_activity' => time()
        ]);
    }

    public function destroy(string $id): bool
    {
        $statement = $this->database->prepare(
            'DELETE FROM sesiones_web WHERE session_id = :session_id'
        );

        return $statement->execute([':session_id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = $this->database->prepare(
            'DELETE FROM sesiones_web WHERE last_activity < :expiration'
        );
        if (!$statement->execute([':expiration' => time() - $max_lifetime])) {
            return false;
        }

        return $statement->rowCount();
    }

    public function validateId(string $id): bool
    {
        $statement = $this->database->prepare(
            'SELECT 1 FROM sesiones_web
             WHERE session_id = :session_id AND last_activity >= :expiration'
        );
        $statement->execute([
            ':session_id' => $id,
            ':expiration' => time() - (int) ini_get('session.gc_maxlifetime')
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }
}
