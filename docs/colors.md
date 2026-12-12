# Colors

> The Color class - create colors from hex, rgb() and rgba() strings or channel values, the named colors, transparency, and comparing colors.

Every method that takes a color takes a `SergiX44\ImageZen\Draws\Color`, never a string or an integer. ImageZen
converts it to the format of the backend in use.

## Creating a color

```php
use SergiX44\ImageZen\Draws\Color;

// from a string
Color::from('#ff0000');
Color::from('#f00');                  // short hex
Color::from('ff0000');                // the # is optional
Color::from('rgb(255, 0, 0)');
Color::from('rgba(255, 0, 0, 0.5)');  // half transparent

// from channel values
Color::rgb(255, 0, 0);
Color::rgba(255, 0, 0, 0.5);

// a named color
Color::red();
Color::transparent();
```

- Red, green and blue go from 0 to 255.
- Alpha goes from `0.0`, fully transparent, to `1.0`, fully opaque. Colors are opaque unless you set it.
- `Color::from()` throws an `InvalidArgumentException` for any other string: color names such as `'red'` and 8-digit
  hex such as `#ff000080` are not supported. Use `Color::red()` and `Color::rgba()` instead.

## Named colors

| Method                 | Value     | Method              | Value     |
|------------------------|-----------|---------------------|-----------|
| `Color::transparent()` | `#000000`, alpha 0 | `Color::white()`  | `#ffffff` |
| `Color::black()`       | `#000000` | `Color::gray()`, `Color::grey()` | `#808080` |
| `Color::silver()`      | `#c0c0c0` | `Color::red()`      | `#ff0000` |
| `Color::maroon()`      | `#800000` | `Color::brown()`    | `#a52a2a` |
| `Color::orange()`      | `#ffa500` | `Color::gold()`     | `#ffd700` |
| `Color::yellow()`      | `#ffff00` | `Color::olive()`    | `#808000` |
| `Color::green()`, `Color::lime()` | `#00ff00` | `Color::greenDark()` | `#008000` |
| `Color::teal()`        | `#008080` | `Color::cyan()`, `Color::aqua()` | `#00ffff` |
| `Color::blue()`        | `#0000ff` | `Color::navy()`     | `#000080` |
| `Color::purple()`      | `#800080` | `Color::magenta()`, `Color::fuchsia()` | `#ff00ff` |
| `Color::pink()`        | `#ffc0cb` | `Color::beige()`    | `#f5f5dc` |
| `Color::wheat()`       | `#f5deb3` |                     |           |

## Reading and changing a color

The channels are public properties, and each has a setter that returns the color:

```php
$color = Color::from('#336699');

$color->red;    // 51
$color->alpha;  // 1.0
$color->toHex(); // "#336699", without the alpha

$faded = $color->copy()->setAlpha(0.4); // the setters change the color itself: copy it first to keep the original
```

[`pickColor()`](https://sergix44.github.io/imagezen/docs/alterations/pickColor.md) returns the color of a pixel as a `Color`.

## Comparing colors

`differs()` tells whether two colors differ by more than a tolerance, from 0 (any difference counts) to 100:

```php
$background = $image->pickColor(0, 0);

if ($background->differs(Color::white(), tolerance: 5)) {
    // the corner is neither white nor almost white
}
```

[`trim()`](https://sergix44.github.io/imagezen/docs/alterations/trim.md) uses the same tolerance to decide which pixels match the border color.

## GD color integers

`Color::fromInt()` reads a color in the integer format of GD, as returned by `imagecolorat()`: `0xAARRGGBB`, where the
alpha byte goes from 0, opaque, to 127, transparent.
