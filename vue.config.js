/*const { defineConfig } = require('@vue/cli-service')
module.exports = defineConfig({
  transpileDependencies: true,
  publicPath: './',
  outputDir: 'dist',
  devServer: {
    port: 8080
  }
})
*/
const { defineConfig } = require('@vue/cli-service');
const path = require('path');

module.exports = defineConfig({
  transpileDependencies: true,
  publicPath: './',
  outputDir: 'dist',
  devServer: {
    port: 8080
  },
  configureWebpack: {
    resolve: {
      alias: {
        '@': path.resolve(__dirname, 'src')
      }
    },
    plugins: [
      // Puedes agregar plugins personalizados aquí
    ]
  },
  chainWebpack: config => {
    // Puedes modificar la configuración de Webpack con `chainWebpack`
    config.module
      .rule('css')
      .oneOf('normal')
      .use('css-loader')
      .loader('css-loader')
      .tap(options => {
        // Modifica las opciones de `css-loader` si es necesario
        return options;
      });
  }
});

