<?php

declare(strict_types=1);

namespace HttpClient\Psr7;

use RuntimeException;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;

class UploadedFile implements UploadedFileInterface
{
    private StreamInterface $stream;
    private ?int $size;
    private int $error;
    private ?string $clientFilename;
    private ?string $clientMediaType;
    private bool $moved = false;

    public function __construct(
        StreamInterface $stream,
        ?int $size = null,
        int $error = \UPLOAD_ERR_OK,
        ?string $clientFilename = null,
        ?string $clientMediaType = null
    ) {
        $this->stream = $stream;
        $this->size = $size;
        $this->error = $error;
        $this->clientFilename = $clientFilename;
        $this->clientMediaType = $clientMediaType;
    }

    public function getStream(): StreamInterface
    {
        if ($this->moved) {
            throw new RuntimeException('Cannot retrieve stream after it has been moved');
        }
        return $this->stream;
    }

    public function moveTo(string $targetPath): void
    {
        if ($this->moved) {
            throw new RuntimeException('Cannot move file after it has been moved');
        }

        if ($this->error !== \UPLOAD_ERR_OK) {
            throw new RuntimeException('Cannot move file due to upload error');
        }

        $this->writeFile($targetPath);
        $this->moved = true;
    }

    private function writeFile(string $targetPath): void
    {
        $directory = dirname($targetPath);
        if (!is_dir($directory) && !mkdir($directory, 0777, true)) {
            throw new RuntimeException("Failed to create directory: $directory");
        }

        $handle = fopen($targetPath, 'wb+');
        if ($handle === false) {
            throw new RuntimeException("Unable to write to: $targetPath");
        }

        $this->stream->rewind();
        while (!$this->stream->eof()) {
            fwrite($handle, $this->stream->read(8192));
        }
        fclose($handle);
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function getError(): int
    {
        return $this->error;
    }

    public function getClientFilename(): ?string
    {
        return $this->clientFilename;
    }

    public function getClientMediaType(): ?string
    {
        return $this->clientMediaType;
    }
}
