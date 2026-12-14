/* eslint-env jest */
import * as React from 'react'
import { shallow } from 'enzyme'
import { FormattedMessage } from 'react-intl'
import { ProposalAdminContentForm, checkProposalContent } from './ProposalAdminContentForm'
import ChangeProposalPublicationStatusMutation from '~/mutations/ChangeProposalPublicationStatusMutation'
import { features } from '~/redux/modules/default'
import { $refType, $fragmentRefs, intlMock, formMock } from '~/mocks'

describe('<ProposalAdminContentForm />', () => {
  const values = {
    media: null,
    responses: [],
    draft: true,
    title: 'some title',
    body: null,
    summary: null,
    author: {
      id: 'toto',
      label: 'Toto',
      value: 'toto',
    },
    theme: null,
    addressText: null,
    category: null,
    district: null,
    address: null,
    estimation: null,
    likers: [
      {
        value: '1',
        label: 'liker-1',
      },
    ],
    facebookUrl: 'https://facebook.com',
    webPageUrl: '',
    twitterUrl: 'https://twitter.com',
    instagramUrl: 'https://instagram.com',
    linkedInUrl: 'https://linkedin.com',
    youtubeUrl: '',
  }
  const props = {
    ...formMock,
    features,
    handleSubmit: jest.fn(),
    intl: intlMock,
    isAdmin: true,
    themes: [
      {
        id: 'theme-1',
        title: 'Theme 1',
      },
      {
        id: 'theme-2',
        title: 'Theme 2',
      },
    ],
    proposal: {
      ' $refType': $refType,
      ' $fragmentRefs': $fragmentRefs,
      id: '1',
      title: 'title-1',
      summary: 'summary',
      body: 'body',
      publicationStatus: 'DRAFT',
      estimation: 1000,
      decision: {
        estimatedCost: null,
        state: 'IN_PROGRESS',
      },
      likers: [
        {
          id: '1',
          displayName: 'liker-1',
        },
      ],
      responses: [
        {
          question: {
            id: '1',
          },
          value: 'value-1',
        },
        {
          question: {
            id: '2',
          },
          medias: [
            {
              id: '1',
              name: 'media-1',
              size: '100',
              url: '',
            },
          ],
        },
      ],
      mergedIn: [],
      mergedFrom: [
        {
          id: '1',
          title: 'Child 1',
          adminUrl: 'http://capco.dev/child1',
        },
        {
          id: '2',
          title: 'Child 2',
          adminUrl: 'http://capco.dev/child2',
        },
      ],
      media: {
        id: '1',
        url: '',
      },
      facebookUrl: 'https://facebook.com',
      webPageUrl: '',
      twitterUrl: 'https://twitter.com',
      instagramUrl: 'https://instagram.com',
      linkedInUrl: 'https://linkedin.com',
      youtubeUrl: '',
      form: {
        id: 'form1',
        adminUrl: 'http://capco.dev/pfrom',
        districts: [],
        categories: [
          {
            id: '1',
            name: 'category-1',
          },
          {
            id: '2',
            name: 'category-2',
          },
        ],
        analysisConfiguration: {
          costEstimationEnabled: false,
          isImmediatelyEffective: false,
        },
        questions: [
          {
            id: '1',
            title: 'title',
            type: 'text',
            helpText: 'Help 1',
            description: null,
            descriptionUsingJoditWysiwyg: false,
            level: 0,
            position: 0,
            number: 1,
            jumps: [],
            destinationJumps: [],
            alwaysJumpDestinationQuestion: null,
            private: false,
            required: true,
            hidden: false,
            validationRule: null,
            __typename: 'SimpleQuestion',
            choices: {
              pageInfo: {
                hasNextPage: false,
              },
              totalCount: 0,
              edges: [],
            },
            isOtherAllowed: false,
          },
        ],
        usingDistrict: true,
        districtMandatory: true,
        usingThemes: true,
        usingDescription: true,
        usingSummary: true,
        themeMandatory: true,
        descriptionMandatory: true,
        usingCategories: true,
        categoryMandatory: true,
        usingAddress: true,
        usingFacebook: true,
        usingWebPage: true,
        usingTwitter: true,
        usingInstagram: true,
        usingYoutube: true,
        usingLinkedIn: true,
        isUsingAnySocialNetworks: true,
      },
      author: {
        id: '1',
        displayName: 'Author',
      },
      theme: {
        id: 'theme-1',
      },
      category: {
        id: '1',
      },
      address: null,
      updatedAt: null,
      district: {
        id: '1',
      },
    },
    responses: [],
    onModerationAction: jest.fn(),
  }
  /**
   * @jest-status legacy
   * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
   * public DOM behavior.
   */
  it('render correctly', () => {
    const wrapper = shallow(<ProposalAdminContentForm {...props} />)
    expect(wrapper).toMatchSnapshot()
  })
  /**
   * @jest-status legacy
   * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
   * public DOM behavior.
   */
  it('render correctly with proposals revisions feature enabled', () => {
    const ownProps = { ...props, features: { ...props.features, proposal_revisions: true } }
    const wrapper = shallow(<ProposalAdminContentForm {...ownProps} />)
    expect(wrapper).toMatchSnapshot()
  })
  /**
   * @jest-status legacy
   * @jest-reason Uses the historical Enzyme renderer and component-tree or instance assertions instead of
   * public DOM behavior.
   */
  it('render correctly with estimation', () => {
    const ownProps = {
      ...props,
      proposal: {
        ...props.proposal,
        form: {
          ...props.proposal.form,
          analysisConfiguration: {
            costEstimationEnabled: true,
            isImmediatelyEffective: true,
          },
        },
        decision: {
          estimatedCost: 10000,
          state: 'DONE',
        },
      },
    }
    const wrapper = shallow(<ProposalAdminContentForm {...ownProps} />)
    expect(wrapper).toMatchSnapshot()
  })

  it('hides moderation actions when the viewer cannot change the status', () => {
    const wrapper = shallow(
      <ProposalAdminContentForm
        {...props}
        proposal={{
          ...props.proposal,
          viewerCanChangeStatus: false,
          publicationStatus: 'MODERATED',
          requiresPriorModeration: true,
          moderatedAt: null,
        }}
      />,
    )

    expect(wrapper.find('#proposal_admin_content_publish')).toHaveLength(0)
    expect(wrapper.find('#proposal_admin_content_trash')).toHaveLength(0)
  })

  it('publishes directly from the content tab and opens the status form only for a refusal', async () => {
    const onModerationAction = jest.fn()
    jest.spyOn(ChangeProposalPublicationStatusMutation, 'commit').mockResolvedValue({
      changeProposalPublicationStatus: { proposal: { id: '1' } },
    } as never)
    const wrapper = shallow(
      <ProposalAdminContentForm
        {...props}
        onModerationAction={onModerationAction}
        proposal={{
          ...props.proposal,
          publicationStatus: 'MODERATED',
          viewerCanChangeStatus: true,
          requiresPriorModeration: true,
          moderatedAt: null,
          author: {
            ...props.proposal.author,
            __typename: 'User',
            isEmailConfirmed: true,
            isViewer: false,
          },
        }}
      />,
    )

    await wrapper.find('#proposal_admin_content_publish').simulate('click')
    wrapper.find('#proposal_admin_content_trash').simulate('click')

    expect(ChangeProposalPublicationStatusMutation.commit).toHaveBeenCalledWith(
      expect.objectContaining({
        input: {
          proposalId: '1',
          publicationStatus: 'PUBLISHED',
          expectedModeratedAt: null,
          expectedUpdatedAt: null,
        },
      }),
    )
    expect(wrapper.find('#proposal_admin_content_published_success')).toHaveLength(1)
    expect(wrapper.find(FormattedMessage).filterWhere(message => message.prop('id') === 'admin.proposal.published')).toHaveLength(
      1,
    )
    expect(onModerationAction).toHaveBeenCalledWith('TRASHED')
  })

  it('reports an obsolete moderation decision to refresh the page', async () => {
    const onProposalConflict = jest.fn()
    const intl = {
      ...intlMock,
      formatDate: jest.fn(() => '25/11/2026'),
      formatTime: jest.fn(() => '10:14'),
    }
    const error = Object.assign(new Error('admin.proposal.moderation.already-moderated'), {
      extensions: {
        moderatedBy: 'admin',
        moderatedAt: '2026-11-25 10:14:03',
      },
    })
    jest.spyOn(ChangeProposalPublicationStatusMutation, 'commit').mockRejectedValue(error)
    const wrapper = shallow(
      <ProposalAdminContentForm
        {...props}
        intl={intl}
        onProposalConflict={onProposalConflict}
        proposal={{
          ...props.proposal,
          publicationStatus: 'MODERATED',
          viewerCanChangeStatus: true,
          requiresPriorModeration: true,
          moderatedAt: null,
          author: {
            ...props.proposal.author,
            __typename: 'User',
            isEmailConfirmed: true,
            isViewer: false,
          },
        }}
      />,
    )

    await wrapper.find('#proposal_admin_content_publish').simulate('click')

    expect(onProposalConflict).toHaveBeenCalledWith({
      id: 'admin.proposal.moderation.already-moderated',
      values: {
        administrator: 'admin',
        date: '25/11/2026',
        time: '10:14',
      },
    })
  })

  it('reports an author update made after the proposal was displayed', async () => {
    const onProposalConflict = jest.fn()
    jest
      .spyOn(ChangeProposalPublicationStatusMutation, 'commit')
      .mockRejectedValue(new Error('admin.proposal.moderation.updated-since-displayed'))
    const wrapper = shallow(
      <ProposalAdminContentForm
        {...props}
        onProposalConflict={onProposalConflict}
        proposal={{
          ...props.proposal,
          publicationStatus: 'MODERATED',
          viewerCanChangeStatus: true,
          requiresPriorModeration: true,
          moderatedAt: null,
          updatedAt: '2026-11-25T10:30:00+00:00',
          author: {
            ...props.proposal.author,
            __typename: 'User',
            isEmailConfirmed: true,
            isViewer: false,
          },
        }}
      />,
    )

    await wrapper.find('#proposal_admin_content_publish').simulate('click')

    expect(onProposalConflict).toHaveBeenCalledWith({
      id: 'admin.proposal.moderation.updated-since-displayed',
    })
  })
  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a snapshot; add explicit assertions for the observable result.
   */
  it('doest not allow title > 255 chars', () => {
    expect(
      checkProposalContent(
        {
          ...values,
          title:
            'bonjour-monsieur-quand-le-minimum-contributif-va-til-etre-revaloriser-significativement-ou-alors-nous-donner-laspa-qui-va-etre-a-900-euros-notre-complementaire-nous-lavons-grace-a-notre-travail-on-devrait-avoir-laspa-notre-complementaire-car-le-minimum-co',
        },
        { ...props.proposal.form },
        features,
        intlMock,
        true,
      ).title,
    ).toMatchInlineSnapshot(`"question.title.max_length"`)
  })
})
