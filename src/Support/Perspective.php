<?php

namespace SergiX44\ImageZen\Support;

use InvalidArgumentException;
use SergiX44\ImageZen\Draws\Size;
use SergiX44\ImageZen\Shapes\Point;

/**
 * A rectangle seen in perspective: the projective transform that lays it onto four corners.
 */
class Perspective
{
    /**
     * Rows of the 3×3 matrix taking a point of the quadrilateral back to the unit square, in homogeneous coordinates.
     *
     * @var array{array{float, float, float}, array{float, float, float}, array{float, float, float}}
     */
    private array $toUnitSquare;

    public function __construct(
        public readonly Point $topLeft,
        public readonly Point $topRight,
        public readonly Point $bottomRight,
        public readonly Point $bottomLeft
    ) {
        $this->assertConvex();
        $this->toUnitSquare = $this->adjugate($this->fromUnitSquare());
    }

    /**
     * The matrix giving, for pixel (x, y) of an area of the destination that starts at ($left, $top), the position to
     * sample in a $width × $height source: (x, y, 1) times the matrix is (u·w, v·w, w), with integer (u, v) at the
     * centre of the source pixels.
     *
     * @return array{array{float, float, float}, array{float, float, float}, array{float, float, float}}
     */
    public function sampling(int $width, int $height, int $left, int $top): array
    {
        // pixel (x, y) of the area has its centre at (left + x + 0.5, top + y + 0.5) of the destination
        $rows = array_map(fn (array $row) => [
            $row[0],
            $row[1],
            $row[0] * ($left + 0.5) + $row[1] * ($top + 0.5) + $row[2],
        ], $this->toUnitSquare);

        [$u, $v, $w] = $rows;
        $scale = fn (array $row, float $size) => array_map(
            fn (float $value, float $homogeneous) => $value * $size - $homogeneous * 0.5,
            $row,
            $w
        );

        return [$scale($u, $width), $scale($v, $height), $w];
    }

    /**
     * Pairs of source and destination coordinates, corner by corner, as ImageMagick's distortImage() takes them.
     *
     * @return list<int>
     */
    public function controlPoints(int $width, int $height): array
    {
        return [
            0, 0, $this->topLeft->x, $this->topLeft->y,
            $width, 0, $this->topRight->x, $this->topRight->y,
            $width, $height, $this->bottomRight->x, $this->bottomRight->y,
            0, $height, $this->bottomLeft->x, $this->bottomLeft->y,
        ];
    }

    /**
     * The pixels of a $size image the quadrilateral covers, with a pixel of margin for its antialiased edges.
     *
     * @return array{int, int, int, int}|null Left, top, width and height, null when the quadrilateral is outside the image
     */
    public function area(Size $size): ?array
    {
        $xs = array_map(fn (Point $corner) => $corner->x, $this->corners());
        $ys = array_map(fn (Point $corner) => $corner->y, $this->corners());

        $left = max(0, min($xs) - 1);
        $top = max(0, min($ys) - 1);
        $right = min($size->width, max($xs) + 1);
        $bottom = min($size->height, max($ys) + 1);

        if ($right <= $left || $bottom <= $top) {
            return null;
        }

        return [$left, $top, $right - $left, $bottom - $top];
    }

    /**
     * The longest the rectangle gets across and down once laid onto the corners.
     */
    public function size(): Size
    {
        $distance = fn (Point $from, Point $to) => (int) ceil(hypot($to->x - $from->x, $to->y - $from->y));

        return new Size(
            max($distance($this->topLeft, $this->topRight), $distance($this->bottomLeft, $this->bottomRight)),
            max($distance($this->topLeft, $this->bottomLeft), $distance($this->topRight, $this->bottomRight))
        );
    }

    /**
     * @return array{Point, Point, Point, Point}
     */
    private function corners(): array
    {
        return [$this->topLeft, $this->topRight, $this->bottomRight, $this->bottomLeft];
    }

    /**
     * A rectangle in perspective is always convex: three corners in a line, or edges that cross, have no matching transform.
     */
    private function assertConvex(): void
    {
        $corners = $this->corners();
        $turns = [];

        foreach ($corners as $i => $corner) {
            $next = $corners[($i + 1) % 4];
            $after = $corners[($i + 2) % 4];
            $turns[] = ($next->x - $corner->x) * ($after->y - $next->y) - ($next->y - $corner->y) * ($after->x - $next->x);
        }

        if (min($turns) <= 0 && max($turns) >= 0) {
            throw new InvalidArgumentException(
                'The corners must form a convex shape, given in order: top-left, top-right, bottom-right, bottom-left.'
            );
        }
    }

    /**
     * The matrix taking the unit square onto the corners, from Heckbert's "Fundamentals of Texture Mapping and Image Warping".
     *
     * @return array{array{float, float, float}, array{float, float, float}, array{float, float, float}}
     */
    private function fromUnitSquare(): array
    {
        [$x0, $y0] = [$this->topLeft->x, $this->topLeft->y];
        [$x1, $y1] = [$this->topRight->x, $this->topRight->y];
        [$x2, $y2] = [$this->bottomRight->x, $this->bottomRight->y];
        [$x3, $y3] = [$this->bottomLeft->x, $this->bottomLeft->y];

        $sumX = $x0 - $x1 + $x2 - $x3;
        $sumY = $y0 - $y1 + $y2 - $y3;
        $denominator = ($x1 - $x2) * ($y3 - $y2) - ($x3 - $x2) * ($y1 - $y2);

        $g = ($sumX * ($y3 - $y2) - ($x3 - $x2) * $sumY) / $denominator;
        $h = (($x1 - $x2) * $sumY - $sumX * ($y1 - $y2)) / $denominator;

        return [
            [$x1 - $x0 + $g * $x1, $x3 - $x0 + $h * $x3, (float) $x0],
            [$y1 - $y0 + $g * $y1, $y3 - $y0 + $h * $y3, (float) $y0],
            [$g, $h, 1.0],
        ];
    }

    /**
     * The inverse of the matrix up to a scale factor, which homogeneous coordinates ignore.
     *
     * @param array{array{float, float, float}, array{float, float, float}, array{float, float, float}} $m
     * @return array{array{float, float, float}, array{float, float, float}, array{float, float, float}}
     */
    private function adjugate(array $m): array
    {
        [[$a, $b, $c], [$d, $e, $f], [$g, $h, $i]] = $m;

        return [
            [$e * $i - $f * $h, $c * $h - $b * $i, $b * $f - $c * $e],
            [$f * $g - $d * $i, $a * $i - $c * $g, $c * $d - $a * $f],
            [$d * $h - $e * $g, $b * $g - $a * $h, $a * $e - $b * $d],
        ];
    }
}
