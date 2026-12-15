const { isTypeDefinitionNode } = require('graphql');
const { ValidationError } = require('graphql-schema-linter');

function NoForbiddenPrefix(context) {
  return {
    enter(node) {
      if (!isTypeDefinitionNode(node)) return;

      const name = node.name.value;
      if (name.startsWith('Internal') || name.startsWith('Preview') || name.startsWith('Public')) {
        context.reportError(
          new ValidationError(
            'no-forbidden-prefix',
            `The type name "${name}" must not start with "Internal", "Preview" or "Public".`,
            [node.name],
          ),
        );
      }
    },
  };
}

module.exports.NoForbiddenPrefix = NoForbiddenPrefix;
