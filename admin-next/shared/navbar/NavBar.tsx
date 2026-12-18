import { Box, Button, Flex, useTheme } from '@cap-collectif/ui'
import useShowMore from '@shared/hooks/useShowMore'
import useWindowWidth from '@shared/hooks/useWindowWidth'
import * as React from 'react'
import { NavBarBreadCrumb, NavBarLink, NavBarLogo, NavBarMenu, NavBarSkipLinks } from './NavBar.components'
import { LinkProps, useNavBarContext } from './NavBar.context'

import { pxToRem } from '@shared/utils/pxToRem'
import { useIntl } from 'react-intl'
import { NavBarTheme } from './NavBar.utils'

type LinkOrMenu = LinkProps & { children?: readonly LinkProps[] }
const navBarZIndex = 1040

const NavBarContent = ({
  links,
  isExtended = false,
  theme,
  isMobile = false,
}: {
  links: readonly LinkOrMenu[]
  isExtended?: boolean
  theme: NavBarTheme
  isMobile?: boolean
}) => {
  const { colors } = useTheme()
  const intl = useIntl()
  const [containerRef, seeMoreRef, handleItemWidth, overflowIndex, shouldDisplaySeeMore] = useShowMore(
    !isMobile,
    links.length,
    { showInitially: false },
  )

  const renderSeeMore = () => {
    const overflowedItems = links.filter((_, index) => index >= Number(overflowIndex))

    return (
      <NavBar.Menu
        ref={seeMoreRef}
        id="see-more"
        links={overflowedItems}
        title={intl.formatMessage({
          id: 'global.navbar.see_more',
        })}
        color={theme.textColor}
        bg={theme.subMenuBackground}
        hoverColor={theme.textHoverColor}
        hoverBg={theme.menuActiveBackground}
      />
    )
  }

  return (
    <Flex
      as="nav"
      role="navigation"
      px={[0, 0, isExtended ? 4 : 8]}
      ref={containerRef}
      flex={1}
      flexWrap="wrap"
      minWidth={0}
      width="100%"
      direction={['column', 'column', 'row']}
      sx={{
        a: {
          '&:focus': { outline: 'none' },
          '&:focus-visible': { outline: '2px solid', outlineColor: 'primary.base', borderRadius: '2px' },
        },
      }}
    >
      {links.map((link, index) => {
        const showBorder = isMobile && index < links.length - 1
        if (index >= Number(overflowIndex)) return null
        return link.children.length ? (
          <NavBar.Menu
            key={index}
            ref={handleItemWidth}
            links={link.children}
            title={link.title}
            color={theme.textColor}
            bg={theme.subMenuBackground}
            hoverBg={theme.menuActiveBackground}
            hoverColor={theme.textHoverColor}
            isMobile={isMobile}
            borderBottom={showBorder ? `1px solid ${colors['neutral-gray']['150']}` : ''}
          />
        ) : (
          <NavBar.Link
            key={index}
            ref={handleItemWidth}
            title={link.title}
            href={link.href}
            isExternalLink={link.isExternalLink}
            color={theme.textColor}
            bg={theme.subMenuBackground}
            hoverColor={theme.textHoverColor}
            borderBottom={showBorder ? `1px solid ${colors['neutral-gray']['150']}` : ''}
          />
        )
      })}
      {!isMobile &&
        (shouldDisplaySeeMore ? (
          renderSeeMore()
        ) : (
          // Keep the button measurable without taking up space in the navigation.
          <div aria-hidden="true" style={{ position: 'absolute', visibility: 'hidden' }}>
            {renderSeeMore()}
          </div>
        ))}
    </Flex>
  )
}

type NavBarProps = {
  children: React.ReactNode
  links: readonly LinkOrMenu[]
  theme: NavBarTheme
  logo: {
    width: number
    height: number
    url: string
  }
  showBorder?: boolean
}

const NavBarWeb = ({ children, links, theme, showBorder, logo }: NavBarProps) => {
  const [isExtended] = React.useState(links.length > 6)
  const { colors } = useTheme()

  return (
    <Flex
      as="header"
      role="banner"
      justifyContent="center"
      bg={theme.menuBackground}
      width="100%"
      borderBottom={showBorder ? `1px solid ${colors['neutral-gray'][150]}` : null}
    >
      <Flex direction="column" bg={theme.menuBackground} overflow="visible" id="main_navbar" width="100%">
        <NavBar.SkipLinks />
        <Flex direction="column" zIndex={navBarZIndex} maxWidth={pxToRem(1280)} width="100%" margin="auto">
          <Flex px={6} justifyContent="space-between" alignItems="center" minHeight="4rem">
            <Flex alignItems="center" flex={1} minWidth={0}>
              <NavBar.Logo logo={logo} />
              {isExtended ? null : <NavBar.Content links={links} isExtended={isExtended} theme={theme} />}
            </Flex>
            {children}
          </Flex>
          {isExtended ? <NavBar.Content links={links} isExtended={isExtended} theme={theme} /> : null}
        </Flex>
        <NavBar.BreadCrumb />
      </Flex>
    </Flex>
  )
}

const NavBarMobile = ({ children, links, theme, showBorder, logo }: NavBarProps) => {
  const [isOpen, setIsOpen] = React.useState(false)
  const intl = useIntl()
  const { colors } = useTheme()

  React.useEffect(() => {
    const body = document?.querySelector('body')
    if (!body) return
    body.style.overflow = isOpen ? 'hidden' : 'scroll'
  }, [isOpen])

  return (
    <Flex
      id="main_navbar"
      as="header"
      role="banner"
      direction="column"
      bg={theme.menuBackground}
      overflow="visible"
      zIndex={navBarZIndex + (isOpen ? 50 : 0)}
      position={isOpen ? 'fixed' : 'relative'}
      width="100vw"
      top={isOpen ? '0' : ''}
      height={isOpen ? '100vw' : ''}
      borderBottom={showBorder ? `1px solid ${colors['neutral-gray'][150]}` : null}
    >
      <NavBar.SkipLinks />
      <Flex
        px={4}
        justifyContent="space-between"
        alignItems="center"
        minHeight="80px"
        borderBottom={isOpen ? `1px solid ${colors['neutral-gray']['150']}` : ''}
      >
        <NavBar.Logo logo={logo} />
        <Button
          variant={isOpen ? 'tertiary' : 'primary'}
          px={4}
          py={3}
          variantColor="primary"
          onClick={() => setIsOpen(!isOpen)}
        >
          {intl.formatMessage({ id: isOpen ? 'global.close' : 'global.menu' })}
        </Button>
      </Flex>
      <NavBar.BreadCrumb isMobile />
      <Box
        bg={theme.menuBackground}
        position="fixed"
        width="100%"
        height="calc(100% - 160px)"
        display={isOpen ? 'block' : 'none'}
        overflow="scroll"
        top="80px" /** bigLogoTop */
        bottom="80px"
      >
        <NavBar.Content links={links} theme={theme} isMobile />
      </Box>
      <Box
        position="fixed"
        height="80px"
        borderTop={isOpen ? `1px solid ${colors['neutral-gray']['150']}` : undefined}
        bottom={0}
        left={0}
        bg={theme.menuBackground}
        width="100vw"
        display="block"
        maxHeight={isOpen ? undefined : 0}
        // Folded menu: its buttons and links are off screen but stay focusable. Hide them, not the whole panel,
        // which also renders the login and registration modals (they must stay visible when opened).
        sx={
          isOpen
            ? undefined
            : {
                '& a, & button': { visibility: 'hidden' },
                '& [role="dialog"] a, & [role="dialog"] button': { visibility: 'visible' },
              }
        }
      >
        {children}
      </Box>
    </Flex>
  )
}

const NavBar = (props: NavBarProps) => {
  const { width } = useWindowWidth()
  const { breadCrumbItems } = useNavBarContext()

  if (width < 1133) return <NavBarMobile {...props} showBorder={!breadCrumbItems.length} />
  return <NavBarWeb {...props} showBorder={!breadCrumbItems.length} />
}

NavBar.Link = NavBarLink
NavBar.Menu = NavBarMenu
NavBar.SkipLinks = NavBarSkipLinks
NavBar.BreadCrumb = NavBarBreadCrumb
NavBar.Logo = NavBarLogo
NavBar.Content = NavBarContent

export default NavBar
