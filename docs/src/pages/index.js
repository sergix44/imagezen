import React, {useState} from 'react';
import clsx from 'clsx';
import Link from '@docusaurus/Link';
import useBaseUrl from '@docusaurus/useBaseUrl';
import Layout from '@theme/Layout';
import MethodPreview from '@site/src/components/MethodPreview';
import styles from './index.module.css';

const INSTALL = 'composer require sergix44/imagezen';

const FEATURES = [
    {
        title: 'The same code on every backend',
        body: <>Write your pipeline once and run it on GD, which ships with most PHP builds, or on Imagick or libvips
            when you need more formats or more speed.</>,
        to: '/docs/supported-formats',
    },
    {
        title: 'Switch backends mid-pipeline',
        body: <><code>switchTo()</code> moves an image to another backend: decode it with GD, then save it as HEIC
            with libvips.</>,
        to: '/docs/alterations/switchTo',
    },
    {
        title: 'Typed from end to end',
        body: <>Enums for formats, positions and backends, named arguments, and a <code>Color</code> object instead
            of loose strings and integers.</>,
        to: '/docs/concepts',
    },
    {
        title: 'Your own methods',
        body: <>Write an alteration class, register it, and call it like a built-in one:{' '}
            <code>$image-&gt;watermark()</code>.</>,
        to: '/docs/extend',
    },
    {
        title: 'Checked against reference images',
        body: <>The test suite compares the output of every method with a reference image, on each backend.</>,
        to: 'https://github.com/sergix44/imagezen/tree/master/tests',
    },
    {
        title: 'Ready for HTTP responses',
        body: <><code>response()</code> returns a PSR-7 response, <code>stream()</code> a PSR-7 stream and{' '}
            <code>base64()</code> a data URI.</>,
        to: '/docs/loading-and-saving',
    },
];

function InstallCommand() {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        await navigator.clipboard.writeText(INSTALL);
        setCopied(true);
        setTimeout(() => setCopied(false), 1500);
    };

    return (
        <div className={styles.install}>
            <code>{INSTALL}</code>
            <button type="button" className={styles.copy} onClick={copy}>
                {copied ? 'Copied' : 'Copy'}
            </button>
        </div>
    );
}

function Hero() {
    return (
        <header className={styles.hero}>
            <div className="container">
                <div className={styles.heroGrid}>
                    <div className={styles.intro}>
                        <h1 className={styles.wordmark}>ImageZen</h1>
                        <p className={styles.lede}>
                            Resize, crop, filter and draw on images in PHP, with one fluent API on top of GD, Imagick
                            or libvips.
                        </p>
                        <InstallCommand/>
                        <div className={styles.actions}>
                            <Link className="button button--primary button--lg" to="/docs/getting-started">
                                Get started
                            </Link>
                            <Link className="button button--secondary button--lg" to="/docs/category/available-methods">
                                Browse methods
                            </Link>
                        </div>
                        <p className={styles.requirements}>Requires PHP 8.3 or later.</p>
                    </div>
                    <MethodPreview/>
                </div>
            </div>
        </header>
    );
}

function Features() {
    return (
        <section className={styles.section}>
            <div className="container">
                <h2 className={styles.sectionTitle}>One API, three image backends</h2>
                <ul className={styles.features}>
                    {FEATURES.map(({title, body, to}) => (
                        <li key={title} className={clsx('card', styles.feature)}>
                            <h3><Link to={to}>{title}</Link></h3>
                            <p>{body}</p>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

function AgentDocs() {
    const llms = useBaseUrl('/llms.txt');
    const llmsFull = useBaseUrl('/llms-full.txt');

    return (
        <section className={styles.agents}>
            <div className="container">
                <div className={styles.agentsGrid}>
                    <h2 className={styles.sectionTitle}>Docs your coding agent can read</h2>
                    <div>
                        <p>
                            Point your coding agent at <a href={llms}>llms.txt</a> for an index of these docs, or
                            at <a href={llmsFull}>llms-full.txt</a> for all of them in one file. Every page is also
                            available as Markdown: add <code>.md</code> to its URL.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    );
}

export default function Home() {
    return (
        <Layout
            title="Image manipulation for PHP"
            description="ImageZen is a PHP 8.3+ image manipulation library with one fluent, typed API on top of GD, Imagick and libvips.">
            <Hero/>
            <main>
                <Features/>
                <AgentDocs/>
            </main>
        </Layout>
    );
}
