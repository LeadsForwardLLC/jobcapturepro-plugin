const path = require('path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const RemoveEmptyScriptsPlugin = require('webpack-remove-empty-scripts');
const TerserPlugin = require('terser-webpack-plugin');
const webpack = require('webpack');
const fs = require('fs');
const { execSync } = require('child_process');

// Swiper's MIT banner, verbatim from the installed package (so the version in
// it never drifts). Webpack erases the original: swiper's entry module is
// re-export-only, so module concatenation drops its whole source — comment
// included — before terser ever sees it. BannerPlugin below re-attaches it to
// the chunks that bundle Swiper, and format.comments keeps it through terser.
const swiperBanner = fs
    .readFileSync(path.resolve(__dirname, 'node_modules/swiper/swiper.mjs'), 'utf8')
    .match(/^\/\*\*[\s\S]*?\*\//)[0];

// The embed reports the same version as the WordPress plugin built from the
// same commit: both read JOBCAPTUREPRO_VERSION in jobcapturepro.php (set with
// scripts/set-version.sh). A missing constant fails the build rather than
// shipping an embed that cannot say what it is.
function pluginVersion() {
    const match = fs
        .readFileSync(path.resolve(__dirname, 'jobcapturepro.php'), 'utf8')
        .match(/define\('JOBCAPTUREPRO_VERSION',\s*'([^']+)'\)/);
    if (!match) throw new Error('Could not read JOBCAPTUREPRO_VERSION from jobcapturepro.php');
    return match[1];
}
const EMBED_VERSION = pluginVersion();

// Build id stamped into the embed bundle (first line of the file, and
// customElements.get('jcp-widget').build at runtime) so whatever is live on
// Firebase Hosting can be traced back to a commit. It is the short commit
// SHA, with "-dirty" appended when the working tree has uncommitted changes.
// Deliberately no timestamp: the same commit must always build the same bytes.
// Only the embed entry references it, so the WordPress bundles do not change
// from commit to commit.
function embedBuildId() {
    const git = (cmd) => execSync(`git ${cmd}`, { cwd: __dirname, stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim();
    try {
        const sha = git('rev-parse --short=7 HEAD');
        const dirty = git('status --porcelain --untracked-files=no') !== '';
        return dirty ? `${sha}-dirty` : sha;
    } catch {
        return 'unknown';
    }
}
const EMBED_BUILD = embedBuildId();

module.exports = {
    entry: {
        // WordPress plugin bundles (paths consumed by wp_enqueue_* — keep stable)
        'js/map': './src/wp/map.js',
        'js/checkins/checkins-pagination': './src/wp/checkins-pagination.js',
        'js/checkins/slider': './src/wp/checkins-slider.js',
        'js/checkins/card-interactions': './src/wp/card-interactions.js',
        'css/tailwind': './src/css/tailwind.css',
        // Self-contained embed for non-WordPress sites (Wix etc.)
        'embed/jcp-embed': './src/embed/index.js',
    },
    output: {
        filename: '[name].min.js',
        path: path.resolve(__dirname, 'dist'),
        clean: true
    },
    optimization: {
        // Setting `minimizer` replaces webpack's default Terser instance, so the
        // terserOptions mirror webpack's own default (compress.passes: 2). The
        // rest keeps third-party license attribution inline in the bundles —
        // the embed ships as a single .js file, so a sibling .LICENSE.txt would
        // never be deployed: extractComments: false stops the extraction (and
        // the banner pointing at the missing file), and format.comments keeps
        // the license comments in place instead.
        minimizer: [
            new TerserPlugin({
                extractComments: false,
                terserOptions: {
                    compress: { passes: 2 },
                    format: {
                        // Strict superset of terser's default "some" filter:
                        // the same regex, plus the plain /** MIT banners that
                        // Swiper and ssr-window ship without an @license
                        // marker (which "some" would therefore drop).
                        comments: (astNode, comment) =>
                            (comment.type === 'comment1' || comment.type === 'comment2') &&
                            (/@preserve|@copyright|@lic|@cc_on|^\**!/i.test(comment.value) ||
                                /Released under the MIT License|Licensed under MIT/.test(comment.value)),
                    },
                },
            }),
        ],
    },
    module: {
        rules: [
            {
                test: /\.?js$/,
                exclude: /node_modules/,
                use: {
                    loader: 'babel-loader',
                    options: {
                        presets: ['@babel/preset-env'],
                    }
                },
            },
            {
                // CSS imported with ?inline-css resolves to the compiled CSS
                // as a string, which the embed injects into a <style> tag.
                test: /\.css$/i,
                resourceQuery: /inline-css/,
                type: 'asset/source',
                use: ['postcss-loader'],
            },
            {
                test: /\.css$/i,
                resourceQuery: { not: [/inline-css/] },
                use: [MiniCssExtractPlugin.loader, 'css-loader', 'postcss-loader'],
            },
        ]
    },
    plugins: [
        new MiniCssExtractPlugin({
            filename: '[name].min.css',
        }),
        new RemoveEmptyScriptsPlugin(),
        new webpack.BannerPlugin({
            banner: swiperBanner,
            raw: true,
            entryOnly: true,
            include: [/jcp-embed/, /checkins\/slider/],
        }),
        // Registered after the Swiper banner so it ends up as the first line
        // of the embed bundle; the leading "!" keeps it through terser.
        new webpack.BannerPlugin({
            banner: `/*! JobCapturePro embed ${EMBED_VERSION} | build ${EMBED_BUILD} */`,
            raw: true,
            entryOnly: true,
            include: [/jcp-embed/],
        }),
        new webpack.DefinePlugin({
            __JCP_EMBED_VERSION__: JSON.stringify(EMBED_VERSION),
            __JCP_EMBED_BUILD__: JSON.stringify(EMBED_BUILD),
        }),
    ],
}
