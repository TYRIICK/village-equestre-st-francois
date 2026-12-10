// Le tampon est borné à 30 secondes et ne quitte jamais le navigateur.
class TramesDictee extends AudioWorkletProcessor {
  constructor() {
    super();
    this.samples = new Int16Array(sampleRate * 30);
    this.used = 0;
    this.finished = false;
    this.port.onmessage = ({ data }) => {
      if (data === "stop") this.finish();
    };
  }

  finish() {
    if (this.finished) return;
    this.finished = true;
    const pcm = this.samples.slice(0, this.used);
    this.port.postMessage({ pcm, rate: sampleRate }, [pcm.buffer]);
  }

  process(inputs) {
    if (this.finished) return false;
    const channel = inputs[0][0];
    if (channel) {
      const count = Math.min(channel.length, this.samples.length - this.used);
      for (let i = 0; i < count; i++) {
        const value = Math.max(-1, Math.min(1, channel[i]));
        this.samples[this.used++] = Math.round(value * (value < 0 ? 32768 : 32767));
      }
      if (this.used === this.samples.length) this.finish();
    }
    return !this.finished;
  }
}
registerProcessor("trames-dictee", TramesDictee);
