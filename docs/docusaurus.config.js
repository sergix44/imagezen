// @ts-check

const {themes: prismThemes} = require('prism-react-renderer');
const sidebars = require('./sidebars.js');

const description = 'ImageZen is a PHP 8.3+ image manipulation library with one fluent, typed API on top of GD, Imagick and libvips.';

/**
 * Doc ids in sidebar order, so llms.txt and llms-full.txt follow the same order as the site.
 * @param {any[]} items
 * @returns {string[]}
 */
const docIds = (items) => items.flatMap((item) => {
    if (typeof item === 'string') {
        return [item];
    }
    if (item.type === 'doc') {
        return [item.id];
    }
    return item.items ? docIds(item.items) : [];
});

/** @type {import('@docusaurus/types').Config} */
const config = {
    title: 'ImageZen',
    tagline: 'Image manipulation for PHP, on GD, Imagick or libvips',
    favicon: 'img/favicon.png',

    url: 'https://sergix44.github.io',
    baseUrl: '/imagezen/',

    organizationName: 'SergiX44',
    projectName: 'imagezen',

    onBrokenLinks: 'throw',

    markdown: {
        hooks: {
            onBrokenMarkdownLinks: 'throw',
        },
    },

    i18n: {
        defaultLocale: 'en',
        locales: ['en'],
    },

    clientModules: [
        require.resolve('@fontsource-variable/bricolage-grotesque/opsz.css'),
        require.resolve('@fontsource-variable/jetbrains-mono/index.css'),
    ],

    presets: [
        [
            'classic',
            /** @type {import('@docusaurus/preset-classic').Options} */
            ({
                docs: {
                    sidebarPath: require.resolve('./sidebars.js'),
                    editUrl: 'https://github.com/sergix44/imagezen/tree/master/docs/',
                },
                blog: {
                    showReadingTime: true,
                    editUrl: 'https://github.com/sergix44/imagezen/tree/master/docs/',
                },
                theme: {
                    customCss: require.resolve('./src/css/custom.css'),
                },
            }),
        ],
    ],

    plugins: [
        [
            'docusaurus-plugin-llms',
            {
                description,
                generateMarkdownFiles: true,
                excludeImports: true,
                removeDuplicateHeadings: true,
                includeOrder: docIds([...sidebars.docs, ...sidebars.methods]).map((id) => `${id}.md`),
                rootContent: [
                    'Every page below is also served as Markdown: add `.md` to its URL. `llms-full.txt` holds all of them in one file.',
                    '',
                    'Key facts for writing code with ImageZen:',
                    '',
                    '- Install with `composer require sergix44/imagezen`. Namespace `SergiX44\\ImageZen`, entry point `Image::make($source, Backend::GD)`, where `$source` is a file path, a URL, a data URI, image bytes or a native image, or `Image::canvas($width, $height)`.',
                    '- Methods that change the image return the same `Image` instance, so calls chain. Getters (`width()`, `height()`, `mime()`, `filesize()`, `exif()`, `iptc()`, `pickColor()`, `basePath()`) return values instead. `exif($key)` and `iptc($key)` return `null` for missing data.',
                    '- Output with `save($path, Format::PNG, $quality)`, `stream()` (PSR-7 stream), `base64()` (data URI) or `response()` (PSR-7 response). `Format::JPG` is the JPEG case, there is no `Format::JPEG`.',
                    '- Colors are `SergiX44\\ImageZen\\Draws\\Color` objects: `Color::from(\'#ff0000\')`, `Color::rgba(255, 0, 0, 0.5)`, `Color::red()`. Methods never take color strings directly.',
                    '- Anchors use the `SergiX44\\ImageZen\\Draws\\Position` enum. Coordinates start at the top-left corner, y grows downwards. `crop()` x/y is the top-left corner of the crop. `rotate()` turns counter-clockwise for positive angles.',
                    '- Backends: `Backend::GD` (default), `Backend::IMAGICK`, `Backend::VIPS` (needs libvips and ext-ffi). `switchTo()` converts an image between them.',
                ].join('\n'),
            },
        ],
    ],

    themeConfig:
    /** @type {import('@docusaurus/preset-classic').ThemeConfig} */
        ({
            image: 'img/social-card.jpg',
            metadata: [
                {name: 'description', content: description},
            ],
            colorMode: {
                respectPrefersColorScheme: true,
            },
            docs: {
                sidebar: {
                    hideable: true,
                },
            },
            navbar: {
                title: 'ImageZen',
                hideOnScroll: false,
                logo: {
                    alt: '',
                    src: 'img/mark.png',
                },
                items: [
                    {
                        type: 'docSidebar',
                        sidebarId: 'docs',
                        position: 'left',
                        label: 'Docs',
                    },
                    {
                        type: 'docSidebar',
                        sidebarId: 'methods',
                        position: 'left',
                        label: 'Methods',
                    },
                    {
                        href: 'https://github.com/sergix44/imagezen',
                        position: 'right',
                        className: 'header-github-link',
                        'aria-label': 'GitHub repository',
                    },
                ],
            },
            footer: {
                links: [
                    {
                        title: 'Docs',
                        items: [
                            {label: 'Getting started', to: '/docs/getting-started'},
                            {label: 'Core concepts', to: '/docs/concepts'},
                            {label: 'Backends and formats', to: '/docs/supported-formats'},
                            {label: 'Methods', to: '/docs/category/available-methods'},
                        ],
                    },
                    {
                        title: 'For AI agents',
                        items: [
                            {label: 'llms.txt', href: 'pathname:///llms.txt'},
                            {label: 'llms-full.txt', href: 'pathname:///llms-full.txt'},
                        ],
                    },
                    {
                        title: 'Project',
                        items: [
                            {label: 'GitHub', href: 'https://github.com/sergix44/imagezen'},
                            {label: 'Releases', href: 'https://github.com/sergix44/imagezen/releases'},
                            {label: 'Packagist', href: 'https://packagist.org/packages/sergix44/imagezen'},
                            {label: 'Blog', to: '/blog'},
                        ],
                    },
                ],
                copyright: `Copyright © ${new Date().getFullYear()} Sergio Brighenti. Released under the AGPL-3.0 license.`,
            },
            prism: {
                theme: {...prismThemes.oneLight, plain: {...prismThemes.oneLight.plain, backgroundColor: '#f5f6f9'}},
                darkTheme: {...prismThemes.palenight, plain: {...prismThemes.palenight.plain, backgroundColor: '#1d2333'}},
                additionalLanguages: ['php', 'bash', 'ini'],
            },
        }),
};

module.exports = config;
