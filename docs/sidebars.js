// @ts-check

const fs = require('fs');
const path = require('path');

/** Method pages (docs/alterations/*.md) by group, in sidebar order. */
const methodGroups = {
    'Create and output': {
        description: 'Load an image or create a blank one, then save, stream or send it.',
        methods: ['make', 'canvas', 'save', 'stream', 'base64', 'response', 'stripMetadata', 'destroy'],
    },
    'Resize, crop and rotate': {
        description: 'Change the size, the framing and the orientation of the image.',
        methods: ['resize', 'widen', 'heighten', 'fit', 'crop', 'resizeCanvas', 'trim', 'rotate', 'flip', 'orientate'],
    },
    'Adjust and filter': {
        description: 'Change colors and apply effects to every pixel.',
        methods: ['brightness', 'contrast', 'gamma', 'colorize', 'greyscale', 'invert', 'opacity', 'limitColors', 'blur', 'heavyBlur', 'sharpen', 'pixelate', 'interlace'],
    },
    'Compose': {
        description: 'Combine the image with other images or colors.',
        methods: ['insert', 'mask', 'fill'],
    },
    'Draw': {
        description: 'Draw pixels, shapes and text on top of the image.',
        methods: ['pixel', 'line', 'rectangle', 'circle', 'ellipse', 'polygon', 'text', 'fitText'],
    },
    'Read information': {
        description: 'Getters: they return a value instead of the image.',
        methods: ['width', 'height', 'mime', 'filesize', 'pickColor', 'metadata', 'exif', 'iptc', 'basePath'],
    },
    'Workflow': {
        description: 'Snapshots, backend switching, filters and custom methods.',
        methods: ['backup', 'reset', 'switchTo', 'filter', 'register'],
    },
};

const grouped = new Set(Object.values(methodGroups).flatMap((group) => group.methods));
const ungrouped = fs.readdirSync(path.join(__dirname, 'docs/alterations'))
    .filter((file) => file.endsWith('.md'))
    .map((file) => file.replace(/\.md$/, ''))
    .filter((method) => !grouped.has(method))
    .sort();

if (ungrouped.length > 0) {
    methodGroups.Other = {description: 'Methods not yet sorted into a group.', methods: ungrouped};
}

/** @type {import('@docusaurus/plugin-content-docs').SidebarsConfig} */
const sidebars = {
    docs: [
        'getting-started',
        'concepts',
        'loading-and-saving',
        'colors',
        'drawing',
        'supported-formats',
        'extend',
        'errors',
    ],
    methods: [
        {
            type: 'category',
            label: 'Methods',
            collapsible: false,
            link: {
                type: 'generated-index',
                slug: '/category/available-methods',
                title: 'Methods',
                description: 'Every method of SergiX44\\ImageZen\\Image, by what it does. Unless the page says otherwise, a method returns the same Image instance, so calls can be chained.',
            },
            items: Object.entries(methodGroups).map(([label, group]) => ({
                type: 'category',
                label,
                collapsed: false,
                link: {type: 'generated-index', description: group.description},
                items: group.methods.map((method) => `alterations/${method}`),
            })),
        },
    ],
};

module.exports = sidebars;
