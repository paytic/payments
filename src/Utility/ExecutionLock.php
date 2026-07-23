<?php

namespace Paytic\Payments\Utility;

class ExecutionLock
{
    protected string $name;

    protected mixed $handle = null;

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function acquire(): bool
    {
        $path = $this->generatePath();
        $handle = fopen($path, 'a+');
        if ($handle === false) {
            return false;
        }
        if (file_exists($path) && chmod($path, 0600) === false) {
            fclose($handle);
            return false;
        }
        if (flock($handle, LOCK_EX | LOCK_NB) === false) {
            fclose($handle);
            return false;
        }
        $this->handle = $handle;
        return true;
    }

    public function release(): void
    {
        if (!is_resource($this->handle)) {
            return;
        }
        flock($this->handle, LOCK_UN);
        fclose($this->handle);
        $this->handle = null;
    }

    protected function generatePath(): string
    {
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'paytic-payments-lock-'
            . $this->sanitizeName($this->name)
            . '-'
            . substr(sha1($this->name), 0, 12)
            . '.lock';
    }

    protected function sanitizeName(string $name): string
    {
        return preg_replace('/[^a-z0-9\-_]+/i', '_', $name) ?: 'lock';
    }
}
