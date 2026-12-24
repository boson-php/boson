<?php

namespace Boson\Internal\WebView {

    use FFI\CData;

    /**
     * Each field is a C function pointer.
     *
     * @internal this is an INTERNAL STRUCT for PHPStan only, please do not use it in your code
     * @psalm-internal Boson\Internal\WebView
     *
     * @seal-properties
     * @seal-methods
     */
    final class CSaucerWebViewEventsStruct extends CData
    {
        public CData $onDomReady;

        public CData $onNavigated;

        public CData $onNavigating;

        public CData $onFaviconChanged;

        public CData $onTitleChanged;

        public CData $onLoad;

        public CData $onMessageReceived;
    }

}


namespace Boson\Internal\Window {

    use FFI\CData;

    /**
     * Each field is a C function pointer.
     *
     * @internal this is an INTERNAL STRUCT for PHPStan only, please do not use it in your code
     * @psalm-internal Boson\Internal\Window
     *
     * @seal-properties
     * @seal-methods
     */
    final class CSaucerWindowEventsStruct extends CData
    {
        public CData $onDecorated;

        public CData $onMaximize;

        public CData $onMinimize;

        public CData $onClosing;

        public CData $onClosed;

        public CData $onResize;

        public CData $onFocus;
    }

}
