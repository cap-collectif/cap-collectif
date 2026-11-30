import * as React from 'react'
import { FormattedMessage } from 'react-intl'

export type Props = {
  link: string
}
export class ProjectTrashButton extends React.PureComponent<Props> {
  render() {
    const { link } = this.props
    return (
      <div className="container text-center old-editor">
        <h2 className="mt-0  project__trash-title">
          <FormattedMessage id="project.show.trashed.short_name" />
        </h2>
        <p className="excerpt">
          <FormattedMessage id="project.show.trashed.text" />
        </p>

        <a
          id="trash-link"
          href={link}
          style={{
            display: 'block',
            borderColor: 'transparent !important',
          }}
        >
          <p>
            <FormattedMessage id="project.show.trashed.display" />
          </p>
        </a>
      </div>
    )
  }
}

export default ProjectTrashButton
