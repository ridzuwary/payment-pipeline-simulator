<?php

declare(strict_types=1);

namespace PaymentSim\Input;

use RuntimeException;

final class LineReader
{
    /** @var resource */
    private $stream;

    private bool $shouldClose;

    /**
     * @param resource $stream
     */
    private function __construct($stream, bool $shouldClose)
    {
        $this->stream = $stream;
        $this->shouldClose = $shouldClose;
    }

    /**
     * @param resource $stdin
     */
    public static function fromInput(?string $path, $stdin): self
    {
        if ($path === null) {
            return new self($stdin, false);
        }

        $stream = @fopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException(sprintf('Unable to open file: %s', $path));
        }

        return new self($stream, true);
    }

    /**
     * @return \Generator<int, array{0:int,1:string}>
     */
    public function read(): \Generator
    {
        $lineNo = 0;

        while (($line = fgets($this->stream)) !== false) {
            $lineNo++;
            yield [$lineNo, rtrim($line, "\r\n")];
        }

        if (!feof($this->stream)) {
            throw new RuntimeException('Failed while reading input stream.');
        }

        if ($this->shouldClose) {
            fclose($this->stream);
        }
    }
}
