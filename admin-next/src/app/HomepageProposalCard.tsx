import {
  Avatar,
  CapUIIcon,
  CapUIIconSize,
  CapUIModalSize,
  Heading,
  Icon as CapIcon,
  Modal,
  Tag,
} from '@cap-collectif/ui'
import CategoryBackground from '@ui/CategoryBackground/CategoryBackground'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import Icon, { ICON_NAME } from '@shared/ui/LegacyIcons/Icon'
import { translateContent } from '@shared/utils/contentTranslator'
import { useDisclosure } from '@liinkiing/react-hooks'
import { useIntl } from 'react-intl'
import type { HomepageSectionData } from './Home'

type Proposal = HomepageSectionData['proposalCards']['nodes'][number]

export default function HomepageProposalCard({ proposal }: { proposal: Proposal }) {
  const intl = useIntl()
  const { isOpen, onOpen, onClose } = useDisclosure(false)
  const showImages = useFeatureFlag('display_pictures_in_depository_proposals_list')
  const showThemes = useFeatureFlag('themes')
  const showDistricts = useFeatureFlag('districts')
  const { author, category, district, theme } = proposal
  const authorName = author?.username || intl.formatMessage({ id: 'global.anonymous' })
  const authorUrl = !author?.isAnonymized && author?.url
  const date = proposal.publishedAt || proposal.createdAt
  const cover = proposal.media?.url || category?.categoryImage?.image?.url
  const categoryIcon = category?.icon && ICON_NAME[category.icon]
  const removed = proposal.trashed && proposal.trashedStatus === 'INVISIBLE'
  const liked = proposal.likers.length
  const likes = liked && intl.formatMessage({ id: 'proposal.likers.count' }, { num: liked })

  return (
    <li className="col-xs-12 col-sm-6 col-md-4 col-lg-3">
      <article
        id={`proposal-${proposal.id}`}
        className={`proposal-preview media--macro block--bordered block--shadowed${author?.vip ? ' bg-vip' : ''}`}
      >
        {showImages && (
          <div className="homepage-proposal-cover">
            {cover ? (
              <img src={cover} alt="" loading="lazy" />
            ) : (
              <>
                <CategoryBackground color={category?.color || '#1E88E5'} />
                {categoryIcon && <Icon name={categoryIcon} size={40} color="#fff" />}
              </>
            )}
            {proposal.isArchived && (
              <Tag className="homepage-proposal-archive" variantColor="infoGray">
                <Tag.Label>{intl.formatMessage({ id: 'global-archived' })}</Tag.Label>
              </Tag>
            )}
          </div>
        )}
        <div className="card__body box">
          <div className="homepage-proposal-author">
            <div className="media-left">
              {author?.avatarUrl ? (
                <img className="cap-avatar" src={author.avatarUrl} alt="" loading="lazy" />
              ) : (
                <Avatar size="md" name={authorName} />
              )}
            </div>
            <div>
              {authorUrl ? <a href={authorUrl}>{authorName}</a> : <span>{authorName}</span>}
              <time className="excerpt small" dateTime={date}>
                {intl.formatDate(date.slice(0, 10), {
                  day: 'numeric',
                  month: 'long',
                  year: 'numeric',
                  timeZone: 'UTC',
                })}
              </time>
            </div>
          </div>
          <hr />
          {removed ? (
            <h3 className="card__title">{intl.formatMessage({ id: 'proposal.show.trashed.contentDeleted' })}</h3>
          ) : (
            <>
              <h3 className="card__title">
                <a href={proposal.url}>{translateContent(proposal.title)}</a>
              </h3>
              {proposal.summaryOrBodyExcerpt && (
                <p className="excerpt small">{translateContent(proposal.summaryOrBodyExcerpt)}</p>
              )}
            </>
          )}
          <ul className="homepage-card-tags tags-list ellipsis">
            {showThemes && theme && (
              <li className="tag">
                <CapIcon name={CapUIIcon.TagO} size={CapUIIconSize.Sm} color="#b3d4dc" />
                {theme.title}
              </li>
            )}
            {category && (
              <li className="tag">
                <CapIcon name={CapUIIcon.TagO} size={CapUIIconSize.Sm} color="#b3d4dc" />
                {category.name}
              </li>
            )}
            {showDistricts && district && (
              <li className="tag">
                <CapIcon name={CapUIIcon.PinO} size={CapUIIconSize.Sm} color="#b3d4dc" />
                {district.name}
              </li>
            )}
            {liked > 0 && (
              <li className="tag">
                <button
                  className="homepage-proposal-likes"
                  type="button"
                  title={intl.formatMessage({ id: 'list-of-favorites' })}
                  onClick={onOpen}
                >
                  <CapIcon name={CapUIIcon.Heart} size={CapUIIconSize.Sm} color="#e32c57" />
                  {likes}
                </button>
              </li>
            )}
          </ul>
        </div>
        {proposal.trashed && (
          <div className="homepage-proposal-moderation">
            {proposal.trashedReason && <p className="excerpt">{proposal.trashedReason}</p>}
            <p>
              {intl.formatMessage({
                id: removed ? 'global.deleted.feminine' : 'proposal.show.trashed.reason.moderated',
              })}
            </p>
          </div>
        )}
      </article>
      {isOpen && (
        <Modal show={isOpen} onClose={onClose} size={CapUIModalSize.Md} ariaLabel={String(likes)}>
          <Modal.Header closeIconLabel={intl.formatMessage({ id: 'close.modal' })}>
            <Heading>{likes}</Heading>
          </Modal.Header>
          <Modal.Body>
            <ul className="homepage-proposal-likers">
              {proposal.likers.map(liker => (
                <li key={liker.id} className="homepage-proposal-author">
                  <Avatar size="md" name={liker.displayName} src={liker.avatarUrl} alt="" />
                  {liker.url && !liker.isAnonymized ? <a href={liker.url}>{liker.displayName}</a> : liker.displayName}
                </li>
              ))}
            </ul>
          </Modal.Body>
        </Modal>
      )}
    </li>
  )
}
