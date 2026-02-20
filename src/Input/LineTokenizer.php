<?php

declare(strict_types=1);

namespace PaymentSim\Input;

final class LineTokenizer
{
    /**
     * @param array<string, int> $minimumTokensByCommand
     *
     * minimum token count includes command token.
     */
    public function __construct(private readonly array $minimumTokensByCommand)
    {
    }

    /**
     * @return list<string>
     */
    public function tokenize(string $line): array
    {
        preg_match_all('/\S+/', $line, $matches, PREG_OFFSET_CAPTURE);
        $tokensWithOffsets = $matches[0];

        if ($tokensWithOffsets === []) {
            return [];
        }

        $commentPos = $this->findCommentPosition($line, $tokensWithOffsets);
        if ($commentPos !== null) {
            $line = substr($line, 0, $commentPos);
            preg_match_all('/\S+/', $line, $matches, PREG_OFFSET_CAPTURE);
            $tokensWithOffsets = $matches[0];
        }

        return array_map(static fn (array $entry): string => $entry[0], $tokensWithOffsets);
    }

    /**
     * @param list<array{0:string,1:int}> $tokensWithOffsets
     */
    private function findCommentPosition(string $line, array $tokensWithOffsets): ?int
    {
        $thirdBoundary = null;
        if (isset($tokensWithOffsets[2])) {
            $thirdBoundary = $tokensWithOffsets[2][1] + strlen($tokensWithOffsets[2][0]);
        }

        $requiredBoundary = null;
        $command = $tokensWithOffsets[0][0];
        $minimum = $this->minimumTokensByCommand[$command] ?? null;
        if ($minimum !== null && isset($tokensWithOffsets[$minimum - 1])) {
            $requiredBoundary = $tokensWithOffsets[$minimum - 1][1] + strlen($tokensWithOffsets[$minimum - 1][0]);
        }

        $offset = 0;
        while (($hashPos = strpos($line, '#', $offset)) !== false) {
            if (($thirdBoundary !== null && $hashPos >= $thirdBoundary)
                || ($requiredBoundary !== null && $hashPos >= $requiredBoundary)) {
                return $hashPos;
            }

            $offset = $hashPos + 1;
        }

        return null;
    }
}
