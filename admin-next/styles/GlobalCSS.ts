import { createGlobalStyle } from 'styled-components'

const GlobalCSS = createGlobalStyle`
  html, body, #__next, #__next > div:first-child {
      height: 100%
  }
    
  html {
    font-size: 14px;
  }
  
  /* Transformed modal ancestors would anchor the fullscreen editor to the modal. */
  html .cap-modal-dialog .cap-modal.jodit_fullsize-box_true {
    transform: none !important;
    transition: none;
  }

  .beamer_defaultBeamerSelector {
      display: none;
  }

  .uppy-StatusBar:not(.is-waiting) {
      width: 340px;
  }
`

export default GlobalCSS
