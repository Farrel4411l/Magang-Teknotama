// ====================================================================
// AI-ENGINE.JS - Minimax + Alpha-Beta Pruning + Piece-Square Tables
// 3 Tingkat Kesulitan: easy, medium (Tactical), hard (Master)
// ====================================================================

(function(global) {
  'use strict';

  const VAL = { P: 100, N: 320, B: 330, R: 500, Q: 900, K: 20000 };

  // Piece-Square Tables dari sudut pandang Putih (index 0 = a8, 63 = h1)
  const PST = {
    P: [
       0,  0,  0,  0,  0,  0,  0,  0,
      50, 50, 50, 50, 50, 50, 50, 50,
      10, 10, 20, 30, 30, 20, 10, 10,
       5,  5, 10, 27, 27, 10,  5,  5,
       0,  0,  0, 24, 24,  0,  0,  0,
       5, -5,-10,  0,  0,-10, -5,  5,
       5, 10, 10,-20,-20, 10, 10,  5,
       0,  0,  0,  0,  0,  0,  0,  0
    ],
    N: [
      -50,-40,-30,-30,-30,-30,-40,-50,
      -40,-20,  0,  0,  0,  0,-20,-40,
      -30,  0, 10, 15, 15, 10,  0,-30,
      -30,  5, 15, 20, 20, 15,  5,-30,
      -30,  0, 15, 20, 20, 15,  0,-30,
      -30,  5, 10, 15, 15, 10,  5,-30,
      -40,-20,  0,  5,  5,  0,-20,-40,
      -50,-40,-30,-30,-30,-30,-40,-50
    ],
    B: [
      -20,-10,-10,-10,-10,-10,-10,-20,
      -10,  0,  0,  0,  0,  0,  0,-10,
      -10,  0,  5, 10, 10,  5,  0,-10,
      -10,  5,  5, 10, 10,  5,  5,-10,
      -10,  0, 10, 10, 10, 10,  0,-10,
      -10, 10, 10, 10, 10, 10, 10,-10,
      -10,  5,  0,  0,  0,  0,  5,-10,
      -20,-10,-10,-10,-10,-10,-10,-20
    ],
    R: [
       0,  0,  0,  0,  0,  0,  0,  0,
       5, 10, 10, 10, 10, 10, 10,  5,
      -5,  0,  0,  0,  0,  0,  0, -5,
      -5,  0,  0,  0,  0,  0,  0, -5,
      -5,  0,  0,  0,  0,  0,  0, -5,
      -5,  0,  0,  0,  0,  0,  0, -5,
      -5,  0,  0,  0,  0,  0,  0, -5,
       0,  0,  0,  5,  5,  0,  0,  0
    ],
    Q: [
      -20,-10,-10, -5, -5,-10,-10,-20,
      -10,  0,  0,  0,  0,  0,  0,-10,
      -10,  0,  5,  5,  5,  5,  0,-10,
       -5,  0,  5,  5,  5,  5,  0, -5,
        0,  0,  5,  5,  5,  5,  0, -5,
      -10,  5,  5,  5,  5,  5,  0,-10,
      -10,  0,  5,  0,  0,  0,  0,-10,
      -20,-10,-10, -5, -5,-10,-10,-20
    ],
    K: [
      -30,-40,-40,-50,-50,-40,-40,-30,
      -30,-40,-40,-50,-50,-40,-40,-30,
      -30,-40,-40,-50,-50,-40,-40,-30,
      -30,-40,-40,-50,-50,-40,-40,-30,
      -20,-30,-30,-40,-40,-30,-30,-20,
      -10,-20,-20,-20,-20,-20,-20,-10,
       20, 20,  0,  0,  0,  0, 20, 20,
       20, 30, 10,  0,  0, 10, 30, 20
    ]
  };

  function mirrorSq(sq) {
    const r = Math.floor(sq / 8);
    const c = sq % 8;
    return (7 - r) * 8 + c;
  }

  function evaluateBoard(engine) {
    let score = 0;
    const b = engine.board;
    for (let sq = 0; sq < 64; sq++) {
      const p = b[sq];
      if (!p) continue;
      const color = p[0];
      const type = p[1];
      const base = VAL[type] || 0;
      const pstVal = PST[type] ? PST[type][color === 'w' ? sq : mirrorSq(sq)] : 0;
      score += color === 'w' ? (base + pstVal) : -(base + pstVal);
    }
    return score;
  }

  function scoreMoveForOrder(m) {
    let s = 0;
    if (m.captured) {
      s += 10 * (VAL[m.captured[1]] || 0) - (VAL[m.piece[1]] || 0);
    }
    if (m.promotion) {
      s += VAL[m.promotion] || 800;
    }
    if (m.castle) s += 60;
    return s;
  }

  function orderMoves(moves) {
    return moves.sort((a, b) => scoreMoveForOrder(b) - scoreMoveForOrder(a));
  }

  function countPieces(engine) {
    let n = 0;
    for (let i = 0; i < 64; i++) if (engine.board[i]) n++;
    return n;
  }

  function chooseBestMove(engine, difficulty) {
    const legal = engine.getLegalMoves();
    if (!legal.length) return null;
    if (legal.length === 1) return legal[0];

    const work = engine.clone();
    const maximizing = work.turn === 'w';
    const piecesLeft = countPieces(work);

    let maxDepth = 2;
    let useQuiescence = false;
    let nodeLimit = 24000;

    if (difficulty === 'easy') {
      maxDepth = 1;
      nodeLimit = 4000;
    } else if (difficulty === 'hard') {
      maxDepth = piecesLeft <= 12 ? 4 : 3;
      useQuiescence = true;
      nodeLimit = 40000;
    } else {
      // medium / tactical
      maxDepth = piecesLeft <= 10 ? 3 : 2;
      nodeLimit = 18000;
    }

    let nodes = 0;

    function quiescence(alpha, beta, isMax, qDepth) {
      nodes++;
      const standPat = evaluateBoard(work);
      if (qDepth <= 0 || nodes >= nodeLimit) return standPat;

      if (isMax) {
        if (standPat >= beta) return beta;
        if (standPat > alpha) alpha = standPat;
      } else {
        if (standPat <= alpha) return alpha;
        if (standPat < beta) beta = standPat;
      }

      const captures = orderMoves(work.getLegalMoves().filter((m) => m.captured || m.promotion));
      for (let i = 0; i < captures.length; i++) {
        const m = captures[i];
        const saved = work._applyRaw(m);
        const val = quiescence(alpha, beta, !isMax, qDepth - 1);
        work._undoRaw(m, saved);
        if (isMax) {
          if (val >= beta) return beta;
          if (val > alpha) alpha = val;
        } else {
          if (val <= alpha) return alpha;
          if (val < beta) beta = val;
        }
      }
      return isMax ? alpha : beta;
    }

    function minimax(depth, alpha, beta, isMax) {
      nodes++;
      const moves = work.getLegalMoves();
      if (moves.length === 0) {
        if (work.inCheck(work.turn)) {
          return isMax ? (-100000 - depth) : (100000 + depth);
        }
        return 0; // stalemate
      }
      if (depth === 0 || nodes >= nodeLimit) {
        return useQuiescence ? quiescence(alpha, beta, isMax, 2) : evaluateBoard(work);
      }

      orderMoves(moves);
      if (isMax) {
        let best = -Infinity;
        for (let i = 0; i < moves.length; i++) {
          const m = moves[i];
          const saved = work._applyRaw(m);
          const val = minimax(depth - 1, alpha, beta, false);
          work._undoRaw(m, saved);
          if (val > best) best = val;
          if (best > alpha) alpha = best;
          if (beta <= alpha) break;
        }
        return best;
      } else {
        let best = Infinity;
        for (let i = 0; i < moves.length; i++) {
          const m = moves[i];
          const saved = work._applyRaw(m);
          const val = minimax(depth - 1, alpha, beta, true);
          work._undoRaw(m, saved);
          if (val < best) best = val;
          if (best < beta) beta = best;
          if (beta <= alpha) break;
        }
        return best;
      }
    }

    const ordered = orderMoves(legal.slice());
    let bestMove = ordered[0];
    let bestScore = maximizing ? -Infinity : Infinity;
    let alpha = -Infinity;
    let beta = Infinity;

    for (let i = 0; i < ordered.length; i++) {
      const m = ordered[i];
      const saved = work._applyRaw(m);
      let val = minimax(maxDepth - 1, alpha, beta, !maximizing);
      work._undoRaw(m, saved);

      if (difficulty === 'easy') {
        val += (Math.random() - 0.5) * 160;
      } else if (difficulty === 'medium') {
        val += (Math.random() - 0.5) * 14;
      }

      if (maximizing) {
        if (val > bestScore) {
          bestScore = val;
          bestMove = m;
        }
        if (bestScore > alpha) alpha = bestScore;
      } else {
        if (val < bestScore) {
          bestScore = val;
          bestMove = m;
        }
        if (bestScore < beta) beta = bestScore;
      }
    }

    return bestMove;
  }

  const ChessAI = { chooseBestMove, evaluateBoard };
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = ChessAI;
  }
  global.ChessAI = ChessAI;
})(typeof window !== 'undefined' ? window : globalThis);
