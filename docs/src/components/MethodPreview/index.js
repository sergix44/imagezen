import React, {useEffect, useState} from 'react';
import clsx from 'clsx';
import CodeBlock from '@theme/CodeBlock';
import useBaseUrl from '@docusaurus/useBaseUrl';
import styles from './styles.module.css';

// The images are rendered by docs/scripts/generate-images.php with the same calls shown here.
const METHODS = [
    {id: 'original', label: 'Original', call: null},
    {id: 'greyscale', label: 'greyscale()', call: '->greyscale()'},
    {id: 'pixelate', label: 'pixelate()', call: '->pixelate(16)'},
    {id: 'blur', label: 'blur()', call: '->blur(12)'},
    {id: 'limitColors', label: 'limitColors()', call: '->limitColors(4)'},
    {id: 'invert', label: 'invert()', call: '->invert()'},
    {id: 'flip', label: 'flip()', call: '->flip(Flip::HORIZONTAL)'},
];

function code(call) {
    return [
        "Image::make('logo.png')",
        '    ->resize(560, 560)',
        ...(call ? [`    ${call}`] : []),
        "    ->save('logo.webp', Format::WEBP);",
    ].join('\n');
}

export default function MethodPreview() {
    const [selected, setSelected] = useState(METHODS[2]);
    const imageUrl = useBaseUrl('/img/preview/');

    // Load every preview up front, so switching method shows the result at once.
    useEffect(() => {
        METHODS.forEach(({id}) => {
            const image = new Image();
            image.src = `${imageUrl}${id}.webp`;
        });
    }, [imageUrl]);

    return (
        <div className={styles.preview}>
            <div className={styles.moon} aria-hidden="true"/>
            <img
                key={selected.id}
                className={styles.image}
                src={`${imageUrl}${selected.id}.webp`}
                width={560}
                height={560}
                alt={selected.call
                    ? `The ImageZen logo after ${selected.label}`
                    : 'The ImageZen logo, unchanged'}
            />
            <div className={styles.methods} role="group" aria-label="Pick a method to apply to the logo">
                {METHODS.map((method) => (
                    <button
                        key={method.id}
                        type="button"
                        className={clsx(styles.method, method.id === selected.id && styles.active)}
                        aria-pressed={method.id === selected.id}
                        onClick={() => setSelected(method)}>
                        {method.label}
                    </button>
                ))}
            </div>
            <CodeBlock language="php" className={styles.code}>{code(selected.call)}</CodeBlock>
        </div>
    );
}
