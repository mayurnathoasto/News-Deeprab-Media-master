import { GET_SETTINGS } from "@/utils/api/api";
import axios from "axios";
import Document, { Html, Head, Main, NextScript } from "next/document";

const CustomDocument = ({ favicon }) => {
  return (
    <Html lang="en" version={process.env.NEXT_PUBLIC_WEB_VERSION} seo={process.env.NEXT_PUBLIC_SEO} dir="ltr">
      <Head>
        <link rel='preconnect' href='https://fonts.googleapis.com' />
        <link rel='preconnect' href='https://fonts.gstatic.com' />
        <link href="https://fonts.googleapis.com/css2?family=Zilla+Slab:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">
        </link>
        {/* Fonts selectable in the admin article editor (keep in sync with admin public/assets/custom/js/editor-formatting.js) */}
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;700&family=Noto+Serif+Devanagari:wght@400;700&family=Mukta:wght@400;700&family=Hind:wght@400;700&family=Roboto:wght@400;700&family=Merriweather:wght@400;700&family=Poppins:wght@400;700&display=swap" rel="stylesheet" />
        <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet"></link>

        <meta name="google-site-verification" content="RHJnfAB6oAFPPdMOdqIAtJf3sFSr3RTNAYnPQ00u22Q" />

        {/* PWA Manifest */}
        <link rel="manifest" href="/manifest.json" />
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
        {/* Favicon */}
        {
          process?.env?.NEXT_PUBLIC_SEO === 'true' &&
          <link rel="icon" href={favicon && favicon ? favicon : './favicon.png'} sizes="32x32" type="image/png" />
        }

        {/* Google Tag Manager Script */}
        <script
          async
          src={`https://www.googletagmanager.com/gtag/js?id=${process.env.NEXT_PUBLIC_MEASUREMENT_ID}`}
        ></script>
        <script
          dangerouslySetInnerHTML={{
            __html: `
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', '${process.env.NEXT_PUBLIC_MEASUREMENT_ID}');
    `,
          }}
        />
        {/* Google Tag Manager Script Ends*/}

        {/* add to any script */}
        <script async src="https://static.addtoany.com/menu/page.js"></script>
      </Head>
      <body className="antialiased !pointer-events-auto">
        <Main />
        <NextScript />
      </body>
    </Html>
  );
}

CustomDocument.getInitialProps = async (ctx) => {
  const initialProps = await Document.getInitialProps(ctx)

  try {
    const apiUrl = process.env.SERVER_API_URL || process.env.NEXT_PUBLIC_API_URL
    const res = await axios.post(
      `${apiUrl}/${process.env.NEXT_PUBLIC_END_POINT}/${GET_SETTINGS}`
    )
    const favicon = res.data?.data?.web_setting?.favicon_icon
    return {
      ...initialProps,
      favicon
    }
  } catch (error) {
    console.error('Error fetching favicon:', error)
    return {
      ...initialProps,
      favicon: null
    }
  }
}

export default CustomDocument
