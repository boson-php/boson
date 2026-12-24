import PostMessageTransport, { type PostMessageExecutor } from "./PostMessageTransport";
import type {Optional} from "../../common/Optional";

declare const window: {
    /**
     * Saucer v8.0 API
     */
    saucer?: {
        internal?: {
            message?: PostMessageExecutor,
        },
    },
};

export default class SaucerPostMessageTransport extends PostMessageTransport {
    static #findGlobalExecutor(): Optional<PostMessageExecutor> {
        return window.saucer?.internal?.message;
    }

    static createFromGlobals(): SaucerPostMessageTransport {
        return new SaucerPostMessageTransport(this.#findGlobalExecutor());
    }

    static isSupported(): boolean {
        return !!this.#findGlobalExecutor();
    }
}
