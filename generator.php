<?php

/*
 * ATTENTION: This file is an insane mess, but it works.
 * It's a quick and dirty way to generate the documentation template for the alterations.
 * It's not meant to be used in any other way than to generate the docs when a new alteration is added.
 * Please, stay away from this file. Or not, I'm not your mom.
 * Feel free to refactor it if you want to.
 */

use SergiX44\ImageZen\DefaultAlterations;
use SergiX44\ImageZen\Image;

require __DIR__ . '/vendor/autoload.php';

$imageReflection = new ReflectionClass(Image::class);

$availableMethods = [
    $imageReflection->getMethod('make'),
    $imageReflection->getMethod('base64'),
    $imageReflection->getMethod('canvas'),
    $imageReflection->getMethod('register'),
    $imageReflection->getMethod('width'),
    $imageReflection->getMethod('height'),
    $imageReflection->getMethod('basePath'),
    $imageReflection->getMethod('filter'),
    $imageReflection->getMethod('save'),
    $imageReflection->getMethod('stream'),
    $imageReflection->getMethod('response'),
    ...(new ReflectionClass(DefaultAlterations::class))?->getMethods(ReflectionMethod::IS_PUBLIC),
    $imageReflection->getMethod('destroy'),
    $imageReflection->getMethod('switchTo'),
    $imageReflection->getMethod('backup'),
    $imageReflection->getMethod('reset'),
];

function exportValue(mixed $value): string
{
    return match (true) {
        $value instanceof UnitEnum => $value::class . '::' . $value->name,
        $value === null => 'null',
        is_bool($value) => $value ? 'true' : 'false',
        is_array($value) => '[' . implode(', ', array_map('exportValue', $value)) . ']',
        default => var_export($value, true),
    };
}

/** @var ReflectionMethod $method */
foreach ($availableMethods as $key => $method) {
    $id = $method->getName();

    $file = __DIR__ . "/docs/docs/alterations/$id.md";
    if (file_exists($file)) {
        $content = file_get_contents($file);
        if (str_contains($content, '_modified_: true')) {
            fwrite(STDOUT, "Skipping $file\n");

            continue;
        }
    }

    // parse docblock
    $docComment = $method->getDocComment();
    $description = null;
    $paramDescriptions = [];
    $returnDescription = null;

    if ($docComment) {
        $lines = explode("\n", $docComment);
        foreach ($lines as $line) {
            if ($description === null && preg_match('/^\s+\*\s+(.+)/', $line, $matches)) {
                $description = trim($matches[1]);
            } elseif (preg_match('/@param\s+([^$]+)\s+\$(\w+)\s+(.+)/', $line, $matches)) {
                $paramDescriptions[trim($matches[2])] = trim($matches[3]);
            } elseif (preg_match('/@return\s+(\S+)\s+(.+)/', $line, $matches)) {
                $returnDescription = trim($matches[2]);
            }
        }
    }

    // parse params
    $paramsList = '';
    $params = [];
    foreach ($method->getParameters() as $parameter) {
        $paramDesc = $paramDescriptions[$parameter->getName()] ?? '';
        $paramsList .= "- `{$parameter->getType()} \${$parameter->getName()}`: $paramDesc\n";

        $param = $parameter->getType() . ' ' . ($parameter->isVariadic() ? '...' : '') . '$' . $parameter->getName();
        if ($parameter->isDefaultValueAvailable()) {
            $param = "[$param = " . exportValue($parameter->getDefaultValue()) . ']';
        }
        $params[] = $param;
    }
    $params = implode(', ', $params);

    // parse return value
    $returnValue = (string) ($method->getReturnType() ?? 'void');
    if ($returnValue === 'self' || $returnValue === 'static') {
        $returnValue = Image::class;
    }

    if ($returnValue === Image::class) {
        $parsedReturnValue = 'Instance of `' . Image::class . '`.';
    } elseif ($returnValue === 'void') {
        $parsedReturnValue = '`void`, no return value.';
    } else {
        $parsedReturnValue = "`{$returnValue}`: $returnDescription";
    }

    if (empty($paramsList)) {
        $paramsList = '_This method has no parameters._';
    }

    $markdown = <<<MARKDOWN
---
sidebar_position: $key
_modified_: false
---
# `$id()`

```php
->$id($params): $returnValue
```

$description

## Parameters

$paramsList

## Returns

$parsedReturnValue

## Example

```php
use SergiX44\ImageZen\Image;

\$image = Image::make('path/to/image.jpg')
    ->$id($params);

```

MARKDOWN;

    file_put_contents($file, $markdown);
    fwrite(STDOUT, "Generated $file\n");
}
