const path = require('path');
const MiniCssExtractPlugin = require('mini-css-extract-plugin');
const TerserPlugin = require('terser-webpack-plugin');
const MonacoWebpackPlugin = require('monaco-editor-webpack-plugin');

module.exports = (env, argv) => {
  const isProduction = argv.mode === 'production';

  return {
    entry: {
      admin: './assets/src/admin/index.tsx',
      'monaco-worker': './assets/src/workers/monaco-worker.ts'
    },
    output: {
      path: path.resolve(__dirname, 'assets/dist'),
      filename: '[name].js',
      chunkFilename: '[name].chunk.js',
      clean: true,
      publicPath: ''
    },
    resolve: {
      extensions: ['.ts', '.tsx', '.js', '.jsx', '.json'],
      alias: {
        '@': path.resolve(__dirname, 'assets/src'),
        '@components': path.resolve(__dirname, 'assets/src/components'),
        '@hooks': path.resolve(__dirname, 'assets/src/hooks'),
        '@stores': path.resolve(__dirname, 'assets/src/stores'),
        '@utils': path.resolve(__dirname, 'assets/src/utils'),
        '@types': path.resolve(__dirname, 'assets/src/types')
      }
    },
    module: {
      rules: [
        {
          test: /\.(ts|tsx|js|jsx)$/,
          exclude: /node_modules/,
          use: {
            loader: 'babel-loader',
            options: {
              presets: [
                ['@babel/preset-env', { targets: 'defaults' }],
                ['@babel/preset-react', { runtime: 'automatic' }],
                '@babel/preset-typescript'
              ]
            }
          }
        },
        {
          test: /\.scss$/,
          use: [
            isProduction ? MiniCssExtractPlugin.loader : 'style-loader',
            'css-loader',
            'postcss-loader',
            'sass-loader'
          ]
        },
        {
          test: /\.css$/,
          use: [
            isProduction ? MiniCssExtractPlugin.loader : 'style-loader',
            'css-loader',
            'postcss-loader'
          ]
        },
        {
          test: /\.(woff|woff2|eot|ttf|otf)$/,
          type: 'asset/resource',
          generator: {
            filename: 'fonts/[name][ext]'
          }
        },
        {
          test: /\.svg$/,
          use: ['@svgr/webpack', 'url-loader']
        }
      ]
    },
    plugins: [
      new MiniCssExtractPlugin({
        filename: '[name].css'
      }),
      new MonacoWebpackPlugin({
        languages: ['php', 'json', 'javascript', 'typescript', 'yaml', 'xml', 'html', 'css'],
        features: [
          'bracketMatching',
          'clipboard',
          'codeAction',
          'codelens',
          'comment',
          'contextmenu',
          'cursorUndo',
          'find',
          'folding',
          'fontZoom',
          'format',
          'gotoError',
          'gotoLine',
          'gotoSymbol',
          'hover',
          'indentation',
          'inPlaceReplace',
          'lineSelection',
          'linesOperations',
          'linkedEditing',
          'links',
          'multicursor',
          'parameterHints',
          'quickCommand',
          'quickOutline',
          'referenceSearch',
          'rename',
          'smartSelect',
          'snippets',
          'suggest',
          'toggleHighContrast',
          'toggleTabFocusMode',
          'transpose',
          'unusualLineTerminators',
          'viewportSemanticTokens',
          'wordHighlighter',
          'wordOperations',
          'wordPartOperations'
        ]
      })
    ],
    optimization: {
      minimizer: [
        new TerserPlugin({
          terserOptions: {
            compress: {
              drop_console: isProduction
            }
          }
        })
      ],
      splitChunks: {
        chunks: 'all',
        cacheGroups: {
          monaco: {
            test: /[\\/]node_modules[\\/]monaco-editor[\\/]/,
            name: 'monaco-editor',
            chunks: 'async',
            priority: 10
          },
          vendor: {
            test: /[\\/]node_modules[\\/]/,
            name: 'vendors',
            chunks: 'all',
            priority: -10
          }
        }
      }
    },
    devtool: isProduction ? 'source-map' : 'eval-source-map',
    externals: {
      react: 'React',
      'react-dom': 'ReactDOM',
      wp: 'wp',
      jquery: 'jQuery',
      lodash: 'lodash'
    },
    performance: {
      hints: isProduction ? 'warning' : false,
      maxEntrypointSize: 512000,
      maxAssetSize: 512000
    }
  };
};
