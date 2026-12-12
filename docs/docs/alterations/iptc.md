---
sidebar_position: 31
_modified_: true
---
# `iptc()`

```php
->iptc([?string $key = null]): array|string|null
```

Retrieve the IPTC data of the image: the caption, keywords, author and copyright that photo agencies and editors add.

The data is read from the file the image was loaded from, so it only works on images loaded from a local path: for
any other image it returns no data. It needs PHP's `iptcparse()` function: without it, `iptc()` throws a
`RuntimeException`.

## Parameters

- `?string $key`: The key to retrieve, or `null` to retrieve all of them

## Returns

`array|string|null`: All the data as an array, or the value of `$key`.

The array always has these keys, with `null` for the fields the file does not set: `DocumentTitle`, `Urgency`,
`Category`, `Subcategories`, `Keywords` (an array), `ReleaseDate`, `ReleaseTime`, `SpecialInstructions`,
`CreationDate`, `CreationTime`, `AuthorByline`, `AuthorTitle`, `City`, `SubLocation`, `State`, `Country`, `OTR`,
`Headline`, `Source`, `PhotoSource`, `Copyright`, `Caption`, `CaptionWriter`.

When the image has no IPTC data, it returns an empty array. For a key the file does not set, or a key not in the list
above, it returns `null`.

## Example

```php
use SergiX44\ImageZen\Image;

$image = Image::make('path/to/photo.jpg');

$iptc = $image->iptc();               // ['DocumentTitle' => null, ..., 'AuthorByline' => 'Jane Doe', ...]
$author = $image->iptc('AuthorByline'); // "Jane Doe"
$keywords = $image->iptc('Keywords');   // ['beach', 'sunset']
```
