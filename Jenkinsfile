pipeline {
    agent any

    options {
        timestamps()
        disableConcurrentBuilds()
    }

    stages {
        stage('Checkout') {
            steps { checkout scm }
        }

        stage('Dependency validation') {
            steps {
                sh 'composer validate --no-check-publish --strict'
                sh 'composer audit --no-interaction'
                sh 'npm ci --ignore-scripts'
                sh 'npm audit --audit-level=high'
            }
        }

        stage('Formatting') {
            steps { sh 'vendor/bin/pint --test' }
        }

        stage('Unit tests') {
            steps {
                sh 'docker compose -f docker-compose.local.yml exec -T app php artisan test tests/Unit tests/Sprint07'
            }
        }

        stage('MySQL integration and API tests') {
            steps {
                sh 'docker compose -f docker-compose.test.yml up -d mysql redis'
                sh 'docker compose -f docker-compose.test.yml run --rm app php artisan migrate:fresh --force'
                sh 'mkdir -p storage/test-results'
                sh 'docker compose -f docker-compose.test.yml run --rm app php artisan test -c phpunit.mysql.xml --log-junit=storage/test-results/junit.xml'
            }
        }

        stage('Frontend validation') {
            steps { sh 'npm run build' }
        }
    }

    post {
        always {
            sh 'docker compose -f docker-compose.test.yml down -v || true'
            junit allowEmptyResults: true, testResults: 'storage/test-results/**/*.xml'
        }
    }
}
