module.exports = function (grunt) {
    grunt.initConfig({
        pkg: grunt.file.readJSON('package.json'),
        exec: {
            composer_install: {
                command: 'composer install'
            },
            server : {
                command : "php -S 0.0.0.0:8043",
                cwd : "public/"
            }
        },
    });
    grunt.loadNpmTasks('grunt-exec');
    grunt.task.registerTask('development',['exec']);
}
// npx browser-sync start --proxy "localhost:8043" --files "public/**/*,app/**/*,modules/**/*,layout/**/*" --no-open