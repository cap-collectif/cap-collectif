import * as React from 'react'
import { Box, BoxProps } from '@cap-collectif/ui'
import getBaseUrl from '@shared/utils/getBaseUrl'
import isDevOrTest from '@shared/utils/isDevOrTest'

export type ImageProps = BoxProps & {
  src?: string
  alt?: string
  sizes?: string
  loading?: 'lazy' | 'eager'
}

export const ImageOriginContext = React.createContext<string | undefined>(undefined)

export const getSrcSet = (src: string, origin?: string) => {
  const baseUrl = origin ?? getBaseUrl()
  const devOrTest = isDevOrTest(baseUrl)
  if (origin && src && !devOrTest) {
    return {
      src,
      srcSet: [320, 640, 960, 1280, 2560]
        .map(width => `${origin}/cdn-cgi/image/width=${width},format=auto/${src} ${width}w`)
        .join(', '),
    }
  }
  if (!devOrTest)
    return {
      srcSet: `
        ${baseUrl}/cdn-cgi/image/width=320,format=auto/${src}   320w,
         ${baseUrl}/cdn-cgi/image/width=640,format=auto/${src}   640w,
         ${baseUrl}/cdn-cgi/image/width=960,format=auto/${src}   960w,
         ${baseUrl}/cdn-cgi/image/width=1280,format=auto/${src} 1280w,
         ${baseUrl}/cdn-cgi/image/width=2560,format=auto/${src} 2560w,
         ${baseUrl}/cdn-cgi/image/dpr=2,format=auto/${src} 2x,
         ${baseUrl}/cdn-cgi/image/dpr=3,format=auto/${src} 3x,
         `,
    }
  return { src }
}

const Image = ({ src, alt, ...props }: ImageProps) => {
  const origin = React.useContext(ImageOriginContext)
  if (!src) return null
  const source = getSrcSet(src, origin)
  if (!source.srcSet) return <Box as="img" loading="lazy" src={src} alt={alt} {...props} />

  return (
    <Box
      as="img"
      loading="lazy"
      {...source}
      sizes="(max-width: 320px) 320px,
        (max-width: 640px) 640px,
        (max-width: 960px) 960px,
        (max-width: 1280px) 1280px,
        (max-width: 2560px) 2560px,"
      alt={alt}
      {...props}
    />
  )
}

export default Image
