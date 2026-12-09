const { execSync } = require('child_process');
const path = require('path');

module.exports = async () => {
  execSync(`python3 ${path.join(__dirname, 'fixtures/make_fixtures.py')} ${path.join(__dirname, 'fixtures/generated')}`, { stdio: 'inherit' });
};
